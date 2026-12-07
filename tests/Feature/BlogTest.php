<?php

namespace Tests\Feature;

use App\Models\BlogAuthor;
use App\Models\BlogPost;
use App\Models\BlogRevision;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\BlogSeeder;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->seed(BlogSeeder::class);
    }

    public function test_starter_posts_are_long_form_with_takeaways_faqs_author_and_products(): void
    {
        $this->assertSame(6, BlogPost::count());
        foreach (BlogPost::all() as $post) {
            $this->assertGreaterThanOrEqual(1200, str_word_count(strip_tags($post->body)), $post->slug);
            $this->assertNotEmpty($post->key_takeaways);
            $this->assertGreaterThanOrEqual(4, count($post->faqList()));
            $this->assertNotNull($post->blog_author_id);
            $this->assertStringNotContainsString('href="/gvt-vs-pgvt-tiles"', $post->body); // links point at /blog/…
        }

        $post = BlogPost::where('slug', 'gvt-vs-pgvt-tiles')->firstOrFail();
        $this->get('/blog/gvt-vs-pgvt-tiles')->assertOk()
            ->assertSee('Key takeaways')->assertSee('In this article')->assertSee('Frequently asked questions')
            ->assertSee('"@type":"FAQPage"', false)->assertSee('"@type":"BlogPosting"', false)->assertSee('"@type":"Person"', false)
            ->assertSee('Technical &amp; Sales Team', false)->assertSee('/blog/author/technical-sales-team', false)
            ->assertSee('data-ajax-form="blog-middle"', false)->assertSee('data-ajax-form="blog-bottom"', false)
            ->assertSee('Tiles mentioned in this article')
            ->assertSee('id="'.\Illuminate\Support\Str::slug(strip_tags(preg_match('/<h2[^>]*>(.*?)<\/h2>/', $post->body, $m) ? $m[1] : '')).'"', false);
    }

    public function test_old_addresses_redirect_and_archives_work(): void
    {
        $this->get('/gvt-vs-pgvt-tiles')->assertStatus(301)->assertRedirect('/blog/gvt-vs-pgvt-tiles');
        $this->get('/blogs')->assertStatus(301)->assertRedirect('/blog');
        $this->get('/blog')->assertOk()->assertSee('GVT vs PGVT');
        $this->get('/blog/tag/porcelain-tiles')->assertOk()->assertSee('Articles about porcelain tiles');
        $this->get('/blog/tag/nothing-here')->assertNotFound();
        $this->get('/blog/author/technical-sales-team')->assertOk()->assertSee('"@type":"ProfilePage"', false);
        $this->get('/blog/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=utf-8')->assertSee('<rss version="2.0"', false)->assertSee('/blog/gvt-vs-pgvt-tiles', false);
        $this->get('/no-such-post')->assertNotFound();
    }

    public function test_inline_blog_form_saves_a_lead_with_the_article(): void
    {
        Mail::fake();
        $this->postJson('/enquiry', ['type' => 'contact', 'contact' => '9825012345', 'country' => 'IN', 'message' => 'Question from the blog article “GVT vs PGVT”.', 'page_url' => url('/blog/gvt-vs-pgvt-tiles')] + $this->formGuard())->assertOk();
        $this->assertStringContainsString('/blog/gvt-vs-pgvt-tiles', Lead::sole()->page_url);
    }

    public function test_drafts_scheduling_preview_and_revisions(): void
    {
        $admin = User::factory()->admin()->create();
        $author = BlogAuthor::firstOrFail();

        $this->actingAs($admin)->post('/admin/blog', [
            'title' => 'Tile trends for 2027', 'body' => '<h2>Big slabs</h2><p>Text.</p>', 'publish' => 'draft', 'blog_author_id' => $author->id,
            'key_takeaways' => "- Slabs are growing\n- Matt finishes are popular", 'faqs' => [['q' => 'Are slabs expensive?', 'a' => 'They cost more per sq ft.'], ['q' => '', 'a' => '']],
            'sidebar_blocks' => ['inquiry', 'search'], 'form_positions' => ['top'],
        ])->assertSessionHasNoErrors();
        $post = BlogPost::where('slug', 'tile-trends-for-2027')->firstOrFail();
        $this->assertSame('draft', $post->status());
        $this->assertSame(['Slabs are growing', 'Matt finishes are popular'], $post->key_takeaways);
        $this->assertCount(1, $post->faqList());
        auth()->logout();
        $this->get('/blog/tile-trends-for-2027')->assertNotFound();

        $preview = \App\Http\Controllers\Admin\BlogPostController::previewUrl($post);
        $this->get($preview)->assertOk()->assertSee('Preview — Draft')->assertSee('noindex, nofollow', false);
        $this->get('/blog/preview/'.$post->id)->assertForbidden(); // unsigned

        // Scheduled for tomorrow: still hidden, then visible.
        $this->actingAs($admin)->put("/admin/blog/{$post->id}", ['title' => 'Tile trends for 2027', 'body' => '<h2>Big slabs</h2><p>New text.</p>', 'publish' => 'publish', 'published_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors()->assertRedirect("/admin/blog/{$post->id}/edit");
        $this->assertSame('scheduled', $post->fresh()->status());
        $this->assertSame(1, BlogRevision::where('blog_post_id', $post->id)->count());
        auth()->logout();
        $this->get('/blog/tile-trends-for-2027')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/blog/tile-trends-for-2027')->assertOk()->assertSee('New text.');

        // Restore the first version.
        $revision = BlogRevision::where('blog_post_id', $post->id)->firstOrFail();
        $this->actingAs($admin)->post("/admin/blog/{$post->id}/revisions/{$revision->id}/restore")->assertRedirect();
        $this->assertStringContainsString('<p>Text.</p>', $post->fresh()->body);
        $this->assertSame(2, BlogRevision::where('blog_post_id', $post->id)->count());

        // Slug change → 301 from the old post address.
        $this->actingAs($admin)->put("/admin/blog/{$post->id}", ['title' => 'Tile trends for 2027', 'slug' => 'tile-trends-2027', 'body' => '<p>x</p>', 'publish' => 'publish', 'published_at' => now()->subHour()->format('Y-m-d\TH:i')]);
        auth()->logout();
        $this->get('/blog/tile-trends-for-2027')->assertRedirect('/blog/tile-trends-2027');
    }

    public function test_upgrade_leaves_edited_posts_alone(): void
    {
        // Edited a minute after the deploy: still the owner's text, so it must stay.
        $edited = BlogPost::where('slug', 'gvt-vs-pgvt-tiles')->firstOrFail();
        $edited->update(['body' => '<p>My own text</p>']);

        $this->assertSame(5, BlogSeeder::upgrade());
        $this->assertSame('<p>My own text</p>', $edited->fresh()->body);
        $this->assertGreaterThan(1200, str_word_count(strip_tags(BlogPost::where('slug', 'best-tiles-for-parking-and-outdoor-areas')->value('body'))));
    }
}
