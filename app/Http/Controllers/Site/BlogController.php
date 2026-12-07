<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        return $this->listing($request, ['heading' => 'Tile blog', 'title' => 'Tile Blog: Buying Guides, Design Ideas & Installation Tips']);
    }

    public function category(Request $request, string $slug)
    {
        $category = BlogCategory::where('slug', $slug)->firstOrFail();

        return $this->listing($request, ['current' => $category, 'heading' => $category->name, 'title' => $category->meta_title ?: $category->name.' – Blog', 'description' => $category->meta_description, 'intro' => $category->intro],
            fn ($q) => $q->where('blog_category_id', $category->id));
    }

    public function tag(Request $request, string $tag)
    {
        // Tags are stored as written ("porcelain tiles"); the address uses the slug.
        $posts = BlogPost::published()->whereNotNull('tags')->get(['id', 'tags']);
        $ids = $posts->filter(fn ($p) => collect($p->tags)->contains(fn ($t) => BlogPost::tagSlug($t) === $tag))->pluck('id');
        $name = $posts->flatMap(fn ($p) => (array) $p->tags)->first(fn ($t) => BlogPost::tagSlug($t) === $tag);
        abort_if($ids->isEmpty(), 404);

        return $this->listing($request, ['heading' => 'Articles about '.$name, 'title' => ucfirst($name).' – Articles', 'tag' => $name], fn ($q) => $q->whereIn('id', $ids));
    }

    public function author(Request $request, string $slug)
    {
        $author = BlogAuthor::where('slug', $slug)->firstOrFail();

        return $this->listing($request, ['heading' => $author->name, 'title' => $author->name.' – Author', 'author' => $author, 'description' => $author->bio ? \Illuminate\Support\Str::limit($author->bio, 155) : null],
            fn ($q) => $q->where('blog_author_id', $author->id));
    }

    public function show(string $slug)
    {
        $post = BlogPost::published()->with(['category', 'blogAuthor'])->where('slug', $slug)->firstOrFail();

        return $this->render($post);
    }

    /** Draft / scheduled preview from the admin (signed link, never indexed). */
    public function preview(BlogPost $post)
    {
        return $this->render($post->load(['category', 'blogAuthor']), preview: true);
    }

    /** RSS 2.0 feed of the latest posts. */
    public function feed()
    {
        $posts = BlogPost::published()->where('noindex', false)->with(['category', 'blogAuthor'])->latest('published_at')->limit(30)->get();

        return response()->view('site.blog.feed', ['posts' => $posts])->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }

    private function render(BlogPost $post, bool $preview = false)
    {
        [$body, $toc] = $post->bodyWithToc();

        return view('site.blog.show', [
            'post' => $post,
            'body' => $body,
            'toc' => count($toc) >= 3 ? $toc : [],
            'preview' => $preview,
            'related' => BlogPost::published()->whereKeyNot($post->id)
                ->when($post->blog_category_id, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
                ->latest('published_at')->limit(3)->get(),
            'products' => $post->productCards(4),
            'popular' => in_array('popular', $post->sidebar(), true) ? self::popular($post->id) : collect(),
        ]);
    }

    private function listing(Request $request, array $context, ?\Closure $scope = null)
    {
        $term = trim((string) $request->query('q'));

        $posts = BlogPost::published()->with(['category', 'blogAuthor'])
            ->when($scope, $scope)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('excerpt', 'like', "%{$term}%")))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return view('site.blog.index', $context + [
            'posts' => $posts,
            'current' => null,
            'term' => $term,
            'blogCategories' => BlogCategory::whereHas('posts', fn ($q) => $q->published())->orderBy('name')->get(),
        ]);
    }

    /** Most-read posts of the last 90 days (from the site's own page views). */
    public static function popular(?int $except = null, int $limit = 5): Collection
    {
        $slugs = Cache::remember('blog:popular', 3600, fn () => rescue(fn () => Event::where('type', 'page_view')->where('path', 'like', '/blog/%')
            ->where('created_at', '>=', now()->subDays(90))->selectRaw('path, count(*) as n')->groupBy('path')->orderByDesc('n')->limit(20)->pluck('path')
            ->map(fn ($p) => trim(substr(strtok($p, '?'), 6), '/'))->filter()->values()->all(), [], report: false));

        $posts = BlogPost::published()->whereIn('slug', $slugs ?: ['-'])->when($except, fn ($q) => $q->whereKeyNot($except))->get()
            ->sortBy(fn ($p) => array_search($p->slug, $slugs))->take($limit);

        return $posts->count() >= 2 ? $posts->values() : BlogPost::published()->when($except, fn ($q) => $q->whereKeyNot($except))->latest('published_at')->limit($limit)->get();
    }
}
