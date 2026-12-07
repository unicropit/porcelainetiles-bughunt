<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeasonBoost;
use App\Models\User;
use Database\Seeders\BlogSeeder;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Backend checks for the admin modules that had little or no test coverage:
 * role access to every admin page, banners, blog authors and categories, CMS pages,
 * team members, settings, redirects, season boosts, visitors and sent messages.
 */
class BackendAdminModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** Pages every signed-in role may open (CRM, reports). */
    private const SHARED_PAGES = [
        '/admin', '/admin/profile', '/admin/leads', '/admin/pipeline', '/admin/follow-ups', '/admin/quotations',
        '/admin/customers', '/admin/analytics', '/admin/links', '/admin/tickets', '/admin/messages-sent', '/admin/visitors',
    ];

    /** Pages only an admin may open (catalogue, content, settings, team, system). */
    private const ADMIN_PAGES = [
        '/admin/settings', '/admin/settings/home', '/admin/settings/contact', '/admin/pages', '/admin/users', '/admin/users/create',
        '/admin/categories', '/admin/products', '/admin/products/create', '/admin/seo', '/admin/security', '/admin/system',
        '/admin/blog', '/admin/blog/create', '/admin/blog-authors', '/admin/blog-authors/create', '/admin/blog-categories',
        '/admin/cities', '/admin/campaigns', '/admin/campaigns/create', '/admin/banners', '/admin/banners/create',
        '/admin/season-boosts', '/admin/season-boosts/create', '/admin/redirects',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PageSeeder::class, CatalogSeeder::class, BlogSeeder::class]);
        $this->admin = User::factory()->admin()->create();
    }

    // ------------------------------------------------------------------ access

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/admin', '/admin/leads', '/admin/settings', '/admin/users'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
    }

    public function test_admin_opens_every_admin_page(): void
    {
        foreach ([...self::SHARED_PAGES, ...self::ADMIN_PAGES] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_sales_and_viewer_open_crm_pages_but_not_admin_pages(): void
    {
        foreach ([User::factory()->sales()->create(), User::factory()->create(['role' => User::ROLE_VIEWER])] as $user) {
            foreach (self::SHARED_PAGES as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
            foreach (self::ADMIN_PAGES as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    /**
     * KNOWN FINDING (expected to fail on the current code): sign-in refuses switched-off members, but a member who is
     * switched off while already signed in keeps using the panel until their session ends. Nothing re-checks
     * is_active on each request. Fix: a small middleware on the admin group that logs out users with is_active = false.
     */
    public function test_switched_off_member_loses_access_on_their_next_request(): void
    {
        $member = User::factory()->sales()->create();
        $this->actingAs($member)->get('/admin/leads')->assertOk();

        $member->update(['is_active' => false]);

        $this->actingAs($member->fresh())->get('/admin/leads')->assertRedirect(route('admin.login'));
    }

    // ----------------------------------------------------------------- banners

    public function test_banner_create_shows_on_the_home_page_and_can_be_hidden(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', [
            'eyebrow' => 'Monsoon offer',
            'headline' => 'Anti-skid tiles for wet floors',
            'text' => 'Matt R9 porcelain for bathrooms and balconies.',
            'cta_label' => 'See matt tiles',
            'cta_url' => '/products?form[]=matt',
            'theme' => 'light',
            'sort' => 5,
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $banner = Banner::where('headline', 'Anti-skid tiles for wet floors')->firstOrFail();
        $this->assertTrue($banner->is_active);
        $this->assertNull($banner->campaign_id);
        $this->get('/')->assertOk()->assertSee('Anti-skid tiles for wet floors');

        $this->actingAs($this->admin)->put("/admin/banners/{$banner->id}", [
            'headline' => 'Anti-skid tiles for wet floors',
            'theme' => 'light',
        ])->assertRedirect();

        $this->assertFalse($banner->fresh()->is_active, 'A banner saved without the "active" box is hidden.');
        $this->get('/')->assertOk()->assertDontSee('Anti-skid tiles for wet floors');
    }

    public function test_banner_validation_blocks_unsafe_links_and_bad_values(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', [
            'headline' => '',
            'theme' => 'purple',
            'cta_url' => 'javascript:alert(1)',
            'cta2_url' => 'not a link',
            'video_url' => 'https://example.com/video.avi',
            'product_ids' => [999999],
        ])->assertSessionHasErrors(['headline', 'theme', 'cta_url', 'cta2_url', 'video_url', 'product_ids.0']);

        $this->assertSame(0, Banner::where('cta_url', 'javascript:alert(1)')->count());
    }

    public function test_banner_duplicate_is_hidden_and_delete_removes_it(): void
    {
        $banner = Banner::create(['headline' => 'Factory prices', 'theme' => 'dark', 'is_active' => true]);

        $this->actingAs($this->admin)->post("/admin/banners/{$banner->id}/duplicate")->assertRedirect();

        $copy = Banner::where('id', '!=', $banner->id)->where('headline', 'like', 'Factory prices%')->latest('id')->firstOrFail();
        $this->assertFalse($copy->is_active, 'A copy starts switched off.');

        $this->actingAs($this->admin)->delete("/admin/banners/{$copy->id}")->assertRedirect(route('admin.banners.index'));
        $this->assertModelMissing($copy);
        $this->assertModelExists($banner);
    }

    public function test_sales_cannot_change_banners(): void
    {
        $sales = User::factory()->sales()->create();
        $banner = Banner::create(['headline' => 'Keep me', 'theme' => 'dark', 'is_active' => true]);

        $this->actingAs($sales)->post('/admin/banners', ['headline' => 'Nope', 'theme' => 'dark'])->assertForbidden();
        $this->actingAs($sales)->delete("/admin/banners/{$banner->id}")->assertForbidden();
        $this->assertModelExists($banner);
    }

    // ---------------------------------------------------------------- blog setup

    public function test_blog_author_create_update_unique_slug_and_delete(): void
    {
        $this->actingAs($this->admin)->post('/admin/blog-authors', [
            'name' => 'Ravi Patel',
            'slug' => 'ravi-patel',
            'role' => 'Technical sales head',
            'bio' => 'Twenty years in Morbi tile plants.',
        ])->assertRedirect(route('admin.blog-authors.index'));

        $author = BlogAuthor::where('slug', 'ravi-patel')->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/blog-authors', ['name' => 'Someone else', 'slug' => 'ravi-patel'])
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin)->put("/admin/blog-authors/{$author->id}", [
            'name' => 'Ravi K. Patel',
            'slug' => 'ravi-patel',
        ])->assertRedirect(route('admin.blog-authors.index'));
        $this->assertSame('Ravi K. Patel', $author->fresh()->name);

        $this->actingAs($this->admin)->delete("/admin/blog-authors/{$author->id}")->assertRedirect(route('admin.blog-authors.index'));
        $this->assertModelMissing($author);
    }

    public function test_blog_category_update_and_validation(): void
    {
        $category = BlogCategory::firstOrFail();
        $other = BlogCategory::where('id', '!=', $category->id)->first();

        $this->actingAs($this->admin)->put("/admin/blog-categories/{$category->id}", [
            'name' => 'Tile buying guides',
            'slug' => $category->slug,
            'intro' => 'How to choose sizes, finishes and grades.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Tile buying guides', $category->fresh()->name);

        $this->actingAs($this->admin)->put("/admin/blog-categories/{$category->id}", [
            'name' => '',
            'slug' => $other?->slug ?? '',
            'category_id' => 999999,
        ])->assertSessionHasErrors(['name', 'slug', 'category_id']);
    }

    // --------------------------------------------------------------- CMS pages

    public function test_page_edit_is_published_and_scripts_are_removed(): void
    {
        $page = Page::where('slug', 'about')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/pages/{$page->id}", [
            'title' => 'About our Morbi factory',
            'body' => '<h2>Our plant</h2><p>Kilns running since day one.</p><script>alert("x")</script>',
            'is_published' => '1',
        ])->assertRedirect(route('admin.pages.edit', $page));

        $this->get('/about')->assertOk()
            ->assertSee('About our Morbi factory')
            ->assertSee('Kilns running since day one.')
            ->assertDontSee('alert("x")', false);
    }

    public function test_unpublished_pages_are_hidden_and_legal_pages_keep_their_address(): void
    {
        $privacy = Page::where('slug', 'privacy-policy')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/pages/{$privacy->id}", [
            'title' => $privacy->title,
            'slug' => 'my-privacy',
            'body' => '<p>Privacy text.</p>',
        ])->assertRedirect();

        $this->assertSame('privacy-policy', $privacy->fresh()->slug, 'Legal pages are linked from the footer, so their address is fixed.');
        $this->assertFalse($privacy->fresh()->is_published);
        $this->get('/privacy-policy')->assertNotFound();
    }

    // ------------------------------------------------------------ team members

    public function test_admin_adds_a_sales_member_with_a_strong_password(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Weak', 'email' => 'weak@example.com', 'role' => 'sales',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Priya Shah', 'email' => 'priya@example.com', 'role' => 'sales',
            'password' => 'Tiles2026secure', 'password_confirmation' => 'Tiles2026secure',
        ])->assertRedirect(route('admin.users.index'));

        $priya = User::where('email', 'priya@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_SALES, $priya->role);
        $this->assertNotSame('Tiles2026secure', $priya->password, 'Passwords are stored hashed.');

        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Copy', 'email' => 'priya@example.com', 'role' => 'superuser',
            'password' => 'Tiles2026secure', 'password_confirmation' => 'Tiles2026secure',
        ])->assertSessionHasErrors(['email', 'role']);
    }

    public function test_admin_cannot_delete_their_own_account_but_can_remove_others(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $this->actingAs($this->admin)->from('/admin/users')->delete("/admin/users/{$this->admin->id}")
            ->assertSessionHasErrors('user');
        $this->assertModelExists($this->admin);

        $this->actingAs($this->admin)->delete("/admin/users/{$viewer->id}")->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($viewer);
    }

    public function test_sales_cannot_manage_the_team(): void
    {
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales)->post('/admin/users', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'admin',
            'password' => 'Tiles2026secure', 'password_confirmation' => 'Tiles2026secure',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    // ---------------------------------------------------------------- settings

    public function test_home_settings_change_the_site_and_the_headline_is_required(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings/home', [
            'hero_title' => '',
        ])->assertSessionHasErrors('hero_title');

        $this->actingAs($this->admin)->put('/admin/settings/home', [
            'hero_eyebrow' => 'Morbi factory',
            'hero_title' => 'Factory-direct porcelain for dealers',
            'about_intro' => 'Our kilns in Morbi supply dealers across India.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/')->assertOk()->assertSee('Our kilns in Morbi supply dealers across India.');
    }

    public function test_unknown_settings_group_is_not_found(): void
    {
        $this->actingAs($this->admin)->get('/admin/settings/does-not-exist')->assertNotFound();
        $this->actingAs($this->admin)->put('/admin/settings/does-not-exist', [])->assertNotFound();
    }

    // --------------------------------------------------------------- redirects

    public function test_redirect_import_saves_good_lines_and_reports_bad_ones(): void
    {
        $this->actingAs($this->admin)->post('/admin/redirects', [
            'lines' => implode("\n", [
                '# old site addresses',
                '/old-tiles /products',
                '/old-contact -> contact',
                '/evil javascript:alert(1)',
                '/same /same',
                '/missing-target',
            ]),
        ])->assertRedirect(route('admin.redirects.index'));

        $this->assertSame('/products', Redirect::where('from_path', '/old-tiles')->value('to_url'));
        $this->assertSame('/contact', Redirect::where('from_path', '/old-contact')->value('to_url'));
        $this->assertSame(0, Redirect::whereIn('from_path', ['/same', '/missing-target'])->count());
        // A target without a leading slash is treated as a path on this site, so a "javascript:" target can never run.
        $evil = Redirect::where('from_path', '/evil')->value('to_url');
        $this->assertTrue($evil === null || str_starts_with($evil, '/'), 'Redirect targets are always local paths or http(s) links.');

        $this->get('/old-tiles')->assertStatus(301)->assertRedirect('/products');
    }

    public function test_redirect_delete(): void
    {
        $redirect = Redirect::create(['from_path' => '/gone', 'to_url' => '/products']);

        $this->actingAs($this->admin)->delete("/admin/redirects/{$redirect->id}")->assertRedirect();

        $this->assertModelMissing($redirect);
    }

    // ----------------------------------------------------------- season boosts

    public function test_season_boost_validation(): void
    {
        $this->actingAs($this->admin)->post('/admin/season-boosts', [
            'name' => '',
            'starts_md' => '13-01',
            'ends_md' => '2026-02-30',
            'boost' => 500,
        ])->assertSessionHasErrors(['name', 'starts_md', 'ends_md', 'boost']);

        $this->assertSame(0, SeasonBoost::count());
    }

    // ---------------------------------------------------------- reports pages

    public function test_visitors_and_messages_sent_pages_show_for_a_viewer(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $this->actingAs($viewer)->get('/admin/visitors')->assertOk();
        $this->actingAs($viewer)->get('/admin/messages-sent')->assertOk();
        $this->actingAs($viewer)->get('/admin/visitors/999999')->assertNotFound();
    }
}
