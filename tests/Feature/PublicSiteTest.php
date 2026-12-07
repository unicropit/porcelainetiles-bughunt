<?php

namespace Tests\Feature;

use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PageSeeder::class, CatalogSeeder::class]);
    }

    public function test_home_page_renders_with_categories(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Porcelain Tiles Co.')
            ->assertSee('Glazed Vitrified Tiles (GVT)')
            ->assertSee('Shop by application')
            ->assertSee('application/ld+json', false);
    }

    public function test_static_pages_render(): void
    {
        foreach (['/about', '/privacy-policy', '/terms-conditions', '/contact', '/products'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_category_pages(): void
    {
        $this->get('/products/porcelain-mosaic-tiles')->assertOk()->assertSee('Porcelain Mosaic Tiles')->assertSee('Penny Round Mosaic White');
        $this->get('/products/does-not-exist')->assertNotFound()->assertSee("We couldn't find that page", false);
    }

    public function test_unpublished_page_is_hidden(): void
    {
        \App\Models\Page::where('slug', 'about')->update(['is_published' => false]);

        $this->get('/about')->assertNotFound();
    }

    public function test_contact_settings_appear_on_site(): void
    {
        app(Settings::class)->put([
            'phone_primary' => '+91 98765 43210',
            'whatsapp_number' => '+91 98765-43210',
            'email_sales' => 'sales@example.com',
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('tel:+919876543210', false)
            ->assertSee('https://wa.me/919876543210', false)
            ->assertSee('sales@example.com');
    }

    public function test_sitemap_and_robots(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('/products/porcelain-mosaic-tiles', false)
            ->assertSee('/about', false);

        app(\App\Support\Settings::class)->put(['allow_indexing' => '1']);
        $this->get('/robots.txt')->assertOk()->assertDontSee('/admin')->assertSee('sitemap.xml')
            ->assertSee("User-agent: GPTBot\n", false)->assertSee("User-agent: CCBot\nDisallow: /\n", false);

        app(\App\Support\Settings::class)->put(['ai_gptbot' => '0']);
        $this->get('/robots.txt')->assertSee("User-agent: ChatGPT-User\nDisallow: /\n", false);
        $this->get('/llms.txt')->assertOk()->assertSee('## Tile collections')->assertSee('/products/porcelain-mosaic-tiles', false);
    }
}
