<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\BlogAuthorController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\PageController;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Tool;
use App\Mcp\ToolError;
use App\Mcp\ToolGroup;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogRevision;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Website content: CMS pages, blog posts (with revisions), blog authors and blog categories. */
class ContentTools extends ToolGroup
{
    private const ADMIN = [User::ROLE_ADMIN];

    public static function tools(): array
    {
        return [...self::pages(), ...self::posts(), ...self::authors(), ...self::blogCategories()];
    }

    /** @return list<Tool> */
    private static function pages(): array
    {
        return [
            Tool::read('list_pages', 'CMS pages (About, Privacy policy, Terms …).', [], [], fn () => [
                'items' => Page::orderBy('title')->get()->map(fn ($p) => Present::model($p, ['url' => $p->url()], ['body']))->all(),
            ], self::ADMIN),

            Tool::read('get_page', 'One CMS page with its HTML body and SEO.', [
                'page' => Schema::ref('Page id or slug'),
            ], ['page'], fn (array $a) => self::pageDetail(self::find(Page::class, $a['page'], ['slug'])), self::ADMIN),

            new Tool('update_page', 'Edit a CMS page. Only the fields you send change. Legal pages (about, privacy-policy, terms-conditions, shipping-policy, refund-returns) keep their address.', [
                'page' => Schema::ref('Page id or slug'),
                'title' => Schema::string('Title (the page H1)', 190),
                'slug' => Schema::string('New address (adds a 301 from the old one)', 150),
                'body' => Schema::string('Body HTML (H2/H3 sections, no H1)', 100000),
                'is_published' => Schema::bool('Visible on the website'),
                'whatsapp_message' => Schema::string('WhatsApp button message on this page', 200),
                'meta_title' => Schema::string('SEO title', 190),
                'meta_description' => Schema::string('SEO description', 300),
                ...Schema::seo(),
            ], ['page'], function (array $a, User $user) {
                $page = self::find(Page::class, $a['page'], ['slug']);
                $current = $page->only(['title', 'body', 'is_published', 'whatsapp_message', 'meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'noindex']);
                $input = self::files(self::merge($current, $a, ['title', 'slug', 'body', 'is_published', 'whatsapp_message', 'meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'noindex', 'og_image', 'remove_og_image']), ['og_image']);

                return self::done(self::call($user, PageController::class, 'update', $input, ['page' => $page]), ['page' => self::pageDetail($page->fresh(), false)]);
            }),
        ];
    }

    /** @return list<Tool> */
    private static function posts(): array
    {
        $fields = [
            'title' => Schema::string('Title (the post H1)', 255),
            'slug' => Schema::string('Address /blog/{slug} (lowercase, numbers, dashes; default from the title)', 190),
            'status' => Schema::enum(['draft', 'published', 'scheduled'], 'Draft, published now, or scheduled (published with a future published_at)'),
            'published_at' => Schema::string('Publish date and time, YYYY-MM-DD HH:MM (India time)'),
            'blog_category_id' => Schema::int('Blog category id (see list_blog_categories)'),
            'new_category' => Schema::string('Or a new blog category name to create and use', 120),
            'excerpt' => Schema::string('Short summary for lists and search results', 600),
            'body' => Schema::string('Article HTML with H2/H3 sections (no H1)', 300000),
            'image' => Schema::file('Featured image (JPG, PNG or WebP, max 4 MB).'),
            'remove_image' => Schema::bool('Remove the featured image'),
            'image_alt' => Schema::string('Featured image alt text', 255),
            'meta_title' => Schema::string('SEO title', 120),
            'meta_description' => Schema::string('SEO description', 300),
            'tags' => Schema::list(['type' => 'string'], 'Tags'),
            'blog_author_id' => Schema::int('Author profile id (see list_blog_authors)'),
            'author' => Schema::string('Author name shown when no profile is chosen', 120),
            'key_takeaways' => Schema::list(['type' => 'string'], 'Key takeaways, one per item'),
            'faqs' => Schema::faqs(),
            'related_product_ids' => Schema::ids('Products shown with the post (max 8)', 8),
            'sidebar_blocks' => Schema::list(Schema::enum(array_keys(BlogPost::SIDEBAR_BLOCKS), 'Block'), 'Sidebar blocks, in order'),
            'form_positions' => Schema::list(Schema::enum(array_keys(BlogPost::FORM_POSITIONS), 'Position'), 'Where inquiry forms appear in the article'),
            'whatsapp_message' => Schema::string('WhatsApp button message on this post', 200),
            ...Schema::seo(),
        ];

        return [
            Tool::read('list_blog_posts', 'Blog posts, newest first, 30 per page.', [
                'q' => Schema::string('Search title'),
                'status' => Schema::enum(['draft', 'scheduled'], 'Only drafts or scheduled posts'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = BlogPost::with(['category:id,name', 'blogAuthor:id,name'])
                    ->when($a['q'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
                    ->when(($a['status'] ?? null) === 'draft', fn ($q) => $q->where('is_published', false))
                    ->when(($a['status'] ?? null) === 'scheduled', fn ($q) => $q->where('is_published', true)->where('published_at', '>', now()))
                    ->orderByDesc('published_at')->orderByDesc('id')
                    ->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn (BlogPost $p) => Present::plain([
                    'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'status' => $p->status(), 'published_at' => $p->published_at,
                    'category' => $p->category?->name, 'author' => $p->blogAuthor?->name ?? $p->author, 'url' => $p->url(),
                ]));
            }, self::ADMIN),

            Tool::read('get_blog_post', 'One blog post with its body, SEO, FAQs, takeaways, related products, a preview link for drafts and the saved revisions.', [
                'post' => Schema::ref('Post id or slug'),
            ], ['post'], fn (array $a) => self::postDetail(self::find(BlogPost::class, $a['post'], ['slug'])), self::ADMIN),

            new Tool('create_blog_post', 'Write a blog post. Default status is draft; send status "published" to publish now, or "scheduled" with a future published_at.', $fields, ['title'], function (array $a, User $user) {
                $defaults = ['form_positions' => ['bottom'], 'sidebar_blocks' => ['inquiry', 'whatsapp', 'products', 'popular'], 'blog_author_id' => BlogAuthor::value('id'), 'status' => 'draft'];
                $before = self::maxId(BlogPost::class);
                $result = self::call($user, BlogPostController::class, 'store', self::postInput(array_merge($defaults, $a), $a));

                return self::done($result, ['post' => ($p = self::created(BlogPost::class, $before)) ? self::postDetail($p, false) : null]);
            }),

            new Tool('update_blog_post', 'Edit a blog post. Only the fields you send change; lists (tags, takeaways, FAQs, products, blocks) replace the current ones. A changed title or body keeps the old version as a revision.', ['post' => Schema::ref('Post id or slug'), ...$fields], ['post'], function (array $a, User $user) {
                $post = self::find(BlogPost::class, $a['post'], ['slug']);
                $current = $post->only(['title', 'slug', 'blog_category_id', 'excerpt', 'body', 'image_alt', 'meta_title', 'meta_description', 'author', 'blog_author_id', 'whatsapp_message', 'focus_keyword', 'canonical_url', 'noindex']) + [
                    'tags' => (array) $post->tags,
                    'key_takeaways' => (array) $post->key_takeaways,
                    'faqs' => (array) $post->faqs,
                    'related_product_ids' => (array) $post->related_product_ids,
                    'sidebar_blocks' => (array) $post->sidebar_blocks,
                    'form_positions' => (array) $post->form_positions,
                    'published_at' => $post->published_at?->format('Y-m-d H:i:s'),
                    'status' => ! $post->is_published ? 'draft' : ($post->published_at?->isFuture() ? 'scheduled' : 'published'),
                ];
                $result = self::call($user, BlogPostController::class, 'update', self::postInput(array_merge($current, $a), $a), ['blog' => $post]);

                return self::done($result, ['post' => self::postDetail($post->fresh(), false)]);
            }),

            new Tool('restore_blog_revision', 'Bring back an earlier version of a post\'s title and body (the current text is kept as a revision).', [
                'post' => Schema::ref('Post id or slug'),
                'revision_id' => Schema::int('Revision id (see get_blog_post → revisions)'),
            ], ['post', 'revision_id'], function (array $a, User $user) {
                $post = self::find(BlogPost::class, $a['post'], ['slug']);
                $revision = self::find(BlogRevision::class, $a['revision_id']);

                return self::done(self::call($user, BlogPostController::class, 'restore', [], ['blog' => $post, 'revision' => $revision]));
            }),

            new Tool('delete_blog_post', 'Delete a blog post and its image. Prefer status draft. Confirm with the user first.', [
                'post' => Schema::ref('Post id or slug'),
            ], ['post'], function (array $a, User $user) {
                return self::done(self::call($user, BlogPostController::class, 'destroy', [], ['blog' => self::find(BlogPost::class, $a['post'], ['slug'])]));
            }, destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function authors(): array
    {
        $fields = [
            'name' => Schema::string('Full name (a real person)', 120),
            'slug' => Schema::string('Address part (default from the name)', 150),
            'role' => Schema::string('Job title', 150),
            'bio' => Schema::string('Short biography', 2000),
            'credentials' => Schema::string('Qualifications / experience', 300),
            'photo' => Schema::file('Photo (PNG, JPG or WebP, max 2 MB).'),
            'remove_photo' => Schema::bool('Remove the photo'),
        ];

        return [
            Tool::read('list_blog_authors', 'Blog author profiles with post counts.', [], [], fn () => [
                'items' => BlogAuthor::withCount('posts')->orderBy('name')->get()->map(fn ($au) => Present::model($au, ['url' => $au->url(), 'photo_url' => $au->photoUrl()]))->all(),
            ], self::ADMIN),

            new Tool('create_blog_author', 'Add a blog author profile. Use real people and real credentials only.', $fields, ['name'], function (array $a, User $user) {
                $before = self::maxId(BlogAuthor::class);
                $result = self::call($user, BlogAuthorController::class, 'store', self::files($a, ['photo']));

                return self::done($result, ['author' => Present::model(self::created(BlogAuthor::class, $before))]);
            }),

            new Tool('update_blog_author', 'Edit a blog author. Only the fields you send change.', ['author' => Schema::ref('Author id or slug'), ...$fields], ['author'], function (array $a, User $user) {
                $author = self::find(BlogAuthor::class, $a['author'], ['slug']);
                $input = self::files(self::merge($author->only(['name', 'slug', 'role', 'bio', 'credentials']), $a, array_keys($a)), ['photo']);
                unset($input['author']);

                return self::done(self::call($user, BlogAuthorController::class, 'update', $input, ['blogAuthor' => $author]), ['author' => Present::model($author->fresh())]);
            }),

            new Tool('delete_blog_author', 'Delete an author profile; their posts stay, without the author link. Confirm with the user first.', [
                'author' => Schema::ref('Author id or slug'),
            ], ['author'], function (array $a, User $user) {
                return self::done(self::call($user, BlogAuthorController::class, 'destroy', [], ['blogAuthor' => self::find(BlogAuthor::class, $a['author'], ['slug'])]));
            }, destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function blogCategories(): array
    {
        $fields = [
            'name' => Schema::string('Name', 120),
            'slug' => Schema::string('Address /blog/category/{slug}', 150),
            'category_id' => Schema::int('Tile collection whose products show with these posts; 0 = none'),
            'intro' => Schema::string('Intro on the category page', 600),
            'meta_title' => Schema::string('SEO title', 190),
            'meta_description' => Schema::string('SEO description', 300),
        ];

        return [
            Tool::read('list_blog_categories', 'Blog categories with post counts and linked tile collection.', [], [], fn () => [
                'items' => BlogCategory::withCount('posts')->with('productCategory:id,name')->orderBy('name')->get()
                    ->map(fn ($c) => Present::model($c, ['url' => $c->url(), 'collection' => $c->productCategory, 'posts' => $c->posts_count]))->all(),
            ], self::ADMIN),

            new Tool('create_blog_category', 'Add a blog category (same as typing a new category on a post). An existing category with the same address is returned instead.', [
                'name' => Schema::string('Name', 120),
            ], ['name'], function (array $a) {
                $name = trim((string) $a['name']);
                if ($name === '' || mb_strlen($name) > 120) {
                    throw new ToolError('Give a name of up to 120 characters.');
                }
                $category = BlogCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);

                return ['ok' => true, 'message' => $category->wasRecentlyCreated ? 'Category created.' : 'Category already existed.', 'category' => Present::model($category)];
            }),

            new Tool('update_blog_category', 'Edit a blog category. Only the fields you send change.', ['blog_category' => Schema::ref('Blog category id or slug'), ...$fields], ['blog_category'], function (array $a, User $user) {
                $c = self::find(BlogCategory::class, $a['blog_category'], ['slug']);
                $input = self::merge($c->only(['name', 'slug', 'category_id', 'intro', 'meta_title', 'meta_description']), $a, array_keys($a));
                unset($input['blog_category']);
                $input['category_id'] = ($input['category_id'] ?? null) ?: null;

                return self::done(self::call($user, BlogCategoryController::class, 'update', $input, ['blogCategory' => $c]), ['blog_category' => Present::model($c->fresh())]);
            }),
        ];
    }

    /**
     * Tool arguments → the blog form's fields.
     *
     * @param  array  $a  current values with the sent arguments on top
     * @param  array  $sent  only the sent arguments
     */
    private static function postInput(array $a, array $sent): array
    {
        $input = collect($a)->except(['post', 'status', 'tags', 'key_takeaways'])->all();
        $status = $a['status'] ?? 'draft';
        $input['is_published'] = $status !== 'draft';
        $when = ! empty($a['published_at']) ? Carbon::parse($a['published_at']) : null;
        if ($status === 'scheduled' && (! $when || $when->isPast())) {
            throw new ToolError('A scheduled post needs a future published_at (YYYY-MM-DD HH:MM).');
        }
        if ($status === 'published' && $when?->isFuture()) {
            if (! empty($sent['published_at'])) {
                throw new ToolError('published_at is in the future: use status "scheduled", or leave published_at out to publish now.');
            }
            $input['published_at'] = now()->format('Y-m-d H:i:s'); // publishing a scheduled post now
        }
        $input['tags'] = implode(', ', (array) ($a['tags'] ?? []));
        $input['key_takeaways'] = implode("\n", (array) ($a['key_takeaways'] ?? []));

        return self::files($input, ['image', 'og_image']);
    }

    private static function pageDetail(Page $page, bool $withBody = true): array
    {
        return Present::model($page, ['url' => $page->url(), 'og_image_url' => Present::asset($page->og_image)], $withBody ? [] : ['body']);
    }

    private static function postDetail(BlogPost $post, bool $withBody = true): array
    {
        $post->load(['category:id,name,slug', 'blogAuthor:id,name', 'revisions.user:id,name']);

        return Present::model($post, [
            'status' => $post->status(),
            'url' => $post->url(),
            'preview_url' => $post->is_published && $post->published_at?->isPast() ? null : BlogPostController::previewUrl($post),
            'image_url' => $post->imageUrl(),
            'category' => $post->category,
            'author_profile' => $post->blogAuthor,
            'reading_minutes' => $post->readingMinutes(),
            'revisions' => $post->revisions->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'by' => $r->user?->name, 'at' => $r->created_at])->all(),
        ], $withBody ? ['legacy_id'] : ['legacy_id', 'body']);
    }
}
