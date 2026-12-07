<?php

namespace Database\Seeders;

use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter blog articles about porcelain tiles (database/data/blog-posts.php): 1,300–1,500 words each,
 * answer-first, with key takeaways, FAQs and product cards. Only creates posts that don't exist yet
 * (by slug), so edits made in the admin are never overwritten — except by upgrade(), which refreshes
 * starter posts nobody has edited.
 */
class BlogSeeder extends Seeder
{
    public int $createdPosts = 0;

    public const AUTHOR = [
        'name' => 'Technical & Sales Team',
        'slug' => 'technical-sales-team',
        'role' => 'Porcelain tile manufacturing, Morbi',
        'bio' => 'Our in-house team answers the questions dealers, builders and architects ask us every day about porcelain and vitrified tiles: which type, size and finish to choose, how to lay them and how to buy direct from the factory. Replace this with the real names, roles and experience of the people who write your articles.',
    ];

    /** Text fingerprints of the short starter posts shipped before the blog upgrade. */
    private const ORIGINAL = [
        'porcelain-vs-vitrified-vs-ceramic-tiles' => 'e3ba33af20e3707bf1118a0377d696a5',
        'gvt-vs-pgvt-tiles' => '8fdaa5bd923747f149a2315367f0c399',
        'how-to-choose-tile-size-for-your-room' => '9801b5e151be73efb56e54cd06a9f6a0',
        'importing-tiles-from-morbi-india-guide' => '0fb606bdd6b35f737db4ae54e43b3283',
        'how-to-install-large-format-porcelain-tiles' => 'bdb9caa22635006b9a9768ee74e7bd37',
        'best-tiles-for-parking-and-outdoor-areas' => '3a28b73bba40454c418465bdcf8ddb98',
    ];

    public static function fingerprint(string $html): string
    {
        return md5(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html)))));
    }

    public function run(): void
    {
        $author = self::author();
        foreach (self::posts() as $i => $post) {
            if (BlogPost::where('slug', $post['slug'])->exists()) {
                continue;
            }
            $published = now()->subDays(3 + $i * 9)->startOfDay()->addHours(10);
            $created = BlogPost::create(self::attributes($post, $author) + [
                'slug' => $post['slug'],
                'image' => $post['image'],
                'image_alt' => $post['title'],
                'is_published' => true,
                'published_at' => $published,
            ]);
            $created->forceFill(['created_at' => $published, 'updated_at' => $published])->saveQuietly();
            $this->createdPosts++;
        }
    }

    /** Refreshes the starter posts on an existing site, leaving any post an admin has edited alone. */
    public static function upgrade(): int
    {
        $author = self::author();
        $updated = 0;
        foreach (self::posts() as $post) {
            $existing = BlogPost::where('slug', $post['slug'])->first();
            if (! $existing) {
                continue;
            }
            // Only the original starter text (or this version already) is replaced — never an admin's edit.
            $text = self::fingerprint((string) $existing->getRawOriginal('body'));
            $untouched = in_array($text, [self::ORIGINAL[$post['slug']] ?? null, self::fingerprint(self::linkPosts($post['body']))], true);
            if ($untouched) {
                $existing->forceFill(self::attributes($post, $author))->save();
                $existing->forceFill(['updated_at' => $existing->created_at])->saveQuietly(); // still "untouched" for the next upgrade
                $updated++;
            } elseif (! $existing->blog_author_id) {
                $existing->forceFill(['blog_author_id' => $author->id])->saveQuietly();
            }
        }

        return $updated;
    }

    private static function author(): BlogAuthor
    {
        return BlogAuthor::firstOrCreate(['slug' => self::AUTHOR['slug']], self::AUTHOR);
    }

    private static function attributes(array $post, BlogAuthor $author): array
    {
        $category = BlogCategory::firstOrCreate(['slug' => Str::slug($post['category'])], ['name' => $post['category']]);
        $collections = Category::whereIn('slug', $post['product_categories'] ?? [])->pluck('id', 'slug');
        $products = collect($post['product_categories'] ?? [])->flatMap(fn ($slug) => isset($collections[$slug])
            ? Product::visible()->where('category_id', $collections[$slug])->orderByDesc('is_featured')->orderBy('sort')->limit(2)->pluck('id') : [])
            ->unique()->take(4)->values()->all();

        return [
            'blog_category_id' => $category->id,
            'blog_author_id' => $author->id,
            'title' => $post['title'],
            'excerpt' => $post['excerpt'],
            'body' => self::linkPosts($post['body']),
            'meta_title' => $post['meta_title'],
            'meta_description' => $post['excerpt'],
            'focus_keyword' => $post['focus_keyword'] ?? null,
            'tags' => $post['tags'],
            'key_takeaways' => $post['key_takeaways'] ?? null,
            'faqs' => $post['faqs'] ?? null,
            'related_product_ids' => $products ?: null,
            'form_positions' => ['middle', 'bottom'],
            'author' => null,
        ];
    }

    /** Links between the starter posts point at /blog/{slug}. */
    private static function linkPosts(string $html): string
    {
        $slugs = array_column(self::posts(), 'slug');

        return preg_replace_callback('#href="/([a-z0-9-]+)"#', fn ($m) => in_array($m[1], $slugs, true) ? 'href="/blog/'.$m[1].'"' : $m[0], $html);
    }

    public static function posts(): array
    {
        return require database_path('data/blog-posts.php');
    }
}
