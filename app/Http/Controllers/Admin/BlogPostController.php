<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogRevision;
use App\Models\Product;
use App\Support\SeoFields;
use Illuminate\Support\Facades\URL;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogPostController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        return view('admin.blog.index', [
            'posts' => BlogPost::with(['category', 'blogAuthor'])
                ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
                ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
                ->when($request->query('status') === 'scheduled', fn ($q) => $q->where('is_published', true)->where('published_at', '>', now()))
                ->orderByDesc('published_at')->orderByDesc('id')->paginate(30)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('admin.blog.form', $this->formData(new BlogPost(['is_published' => false, 'published_at' => now(), 'form_positions' => ['bottom'], 'sidebar_blocks' => ['inquiry', 'whatsapp', 'products', 'popular'], 'blog_author_id' => BlogAuthor::value('id')])));
    }

    public function store(Request $request)
    {
        $seo = SeoFields::validate($request);
        $post = BlogPost::create($this->validated($request, new BlogPost));
        $this->handleImage($request, $post);
        SeoFields::apply($seo, $request, $post, 'share');

        return redirect()->route('admin.blog.edit', $post)->with('status', 'Post created.');
    }

    public function edit(BlogPost $blog)
    {
        return view('admin.blog.form', $this->formData($blog->load('revisions.user')));
    }

    public function update(Request $request, BlogPost $blog)
    {
        $seo = SeoFields::validate($request);
        $data = $this->validated($request, $blog);
        // Keep the version being replaced (requirements 21.5), when the title or text changes.
        if ($blog->title !== $data['title'] || (string) $blog->getRawOriginal('body') !== (string) \App\Support\HtmlSanitizer::clean((string) $data['body'])) {
            BlogRevision::create(['blog_post_id' => $blog->id, 'user_id' => $request->user()->id, 'title' => (string) $blog->title, 'body' => $blog->getRawOriginal('body'), 'created_at' => now()]);
            $old = $blog->revisions()->pluck('id')->slice(BlogRevision::KEEP);
            if ($old->isNotEmpty()) {
                BlogRevision::whereIn('id', $old->all())->delete();
            }
        }
        $blog->update($data);
        $this->handleImage($request, $blog);
        SeoFields::apply($seo, $request, $blog, 'share');

        return redirect()->route('admin.blog.edit', $blog)->with('status', 'Post saved.');
    }

    public function restore(Request $request, BlogPost $blog, BlogRevision $revision)
    {
        abort_unless($revision->blog_post_id === $blog->id, 404);
        BlogRevision::create(['blog_post_id' => $blog->id, 'user_id' => $request->user()->id, 'title' => (string) $blog->title, 'body' => $blog->getRawOriginal('body'), 'created_at' => now()]);
        $blog->update(['title' => $revision->title, 'body' => $revision->body]);

        return redirect()->route('admin.blog.edit', $blog)->with('status', 'Version from '.$revision->created_at->format('d M Y, h:i A').' restored (the replaced text was kept as a revision).');
    }

    /** Signed link to see a draft or scheduled post as visitors will (valid 2 days). */
    public static function previewUrl(BlogPost $post): string
    {
        return URL::temporarySignedRoute('blog.preview', now()->addDays(2), ['post' => $post->id]);
    }

    public function destroy(BlogPost $blog)
    {
        Uploads::delete($blog->image);
        $blog->delete();

        return redirect()->route('admin.blog.index')->with('status', 'Post deleted.');
    }

    private function validated(Request $request, BlogPost $post): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(['category', 'tag', 'author', 'preview', 'feed']), Rule::unique('blog_posts', 'slug')->ignore($post->id)],
            'blog_category_id' => 'nullable|exists:blog_categories,id',
            'new_category' => 'nullable|string|max:120',
            'excerpt' => 'nullable|string|max:600',
            'body' => 'nullable|string|max:300000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_alt' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:300',
            'tags' => 'nullable|string|max:500',
            'author' => 'nullable|string|max:120',
            'blog_author_id' => 'nullable|exists:blog_authors,id',
            'published_at' => 'nullable|date',
            'key_takeaways' => 'nullable|string|max:3000',
            'faqs' => 'nullable|array|max:15',
            'faqs.*.q' => 'nullable|string|max:300',
            'faqs.*.a' => 'nullable|string|max:2000',
            'related_product_ids' => 'nullable|array|max:8',
            'related_product_ids.*' => 'integer|exists:products,id',
            'sidebar_blocks' => 'nullable|array',
            'sidebar_blocks.*' => Rule::in(array_keys(BlogPost::SIDEBAR_BLOCKS)),
            'form_positions' => 'nullable|array',
            'form_positions.*' => Rule::in(array_keys(BlogPost::FORM_POSITIONS)),
            'whatsapp_message' => 'nullable|string|max:200',
        ], ['slug.regex' => 'Use lowercase letters, numbers and dashes only.', 'slug.not_in' => 'This address is used by the blog itself.']);

        if (! empty($data['new_category'])) {
            $name = trim($data['new_category']);
            $data['blog_category_id'] = BlogCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
        }

        return [
            'title' => $data['title'],
            'slug' => ($data['slug'] ?? null) ?: ($post->slug ?: BlogPost::uniqueSlug($data['title'])),
            'blog_category_id' => $data['blog_category_id'] ?? null,
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'] ?? null,
            'image_alt' => $data['image_alt'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'tags' => collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => trim($t))->filter()->values()->all() ?: null,
            'author' => $data['author'] ?? null,
            'blog_author_id' => $data['blog_author_id'] ?? null,
            // Draft (not published), published, or scheduled (published with a future date and time).
            'is_published' => $request->input('publish') === 'draft' ? false : ($request->has('publish') ? true : $request->boolean('is_published')),
            'published_at' => $data['published_at'] ?? ($post->published_at ?? now()),
            'key_takeaways' => array_values(array_filter(array_map(fn ($l) => trim(strip_tags($l), " \t-•*"), preg_split('/\R/', (string) ($data['key_takeaways'] ?? ''))))) ?: null,
            'faqs' => array_values(array_filter(array_map(fn ($f) => ['q' => trim(strip_tags((string) ($f['q'] ?? ''))), 'a' => trim(strip_tags((string) ($f['a'] ?? '')))], (array) ($data['faqs'] ?? [])), fn ($f) => $f['q'] !== '' && $f['a'] !== '')) ?: null,
            'related_product_ids' => ! empty($data['related_product_ids']) ? array_map('intval', array_values($data['related_product_ids'])) : null,
            'sidebar_blocks' => array_values($data['sidebar_blocks'] ?? []),
            'form_positions' => array_values($data['form_positions'] ?? []),
            'whatsapp_message' => $data['whatsapp_message'] ?? null,
        ];
    }

    private function handleImage(Request $request, BlogPost $post): void
    {
        if ($request->boolean('remove_image') && $post->image) {
            Uploads::delete($post->image);
            $post->update(['image' => null]);
        }
        if ($request->hasFile('image')) {
            Uploads::delete($post->image);
            $post->update(['image' => Uploads::store($request->file('image'), 'blog', $post->slug)]);
        }
    }

    private function formData(BlogPost $post): array
    {
        return [
            'post' => $post,
            'categoryOptions' => $this->categoryOptions(),
            'authors' => BlogAuthor::orderBy('name')->get(['id', 'name']),
            'products' => Product::visible()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function categoryOptions()
    {
        return BlogCategory::orderBy('name')->pluck('name', 'id');
    }
}
