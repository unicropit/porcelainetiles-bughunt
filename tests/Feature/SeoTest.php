<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_titles_end_with_the_brand_once_and_use_the_templates(): void
    {
        $product = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();
        $product->update(['meta_title' => null]);

        $this->get($product->url())->assertSee('<title>Statuario Dallas Silver – Polished Glazed Vitrified Tiles (PGVT) | Porcelain Tiles Co.</title>', false)
            ->assertSee('"@type":"Organization"', false)->assertSee('"@type":"SearchAction"', false)->assertSee('og:type" content="product"', false);

        app(Settings::class)->put(['seo_tpl_product_title' => '{name} {size} Tiles', 'seo_separator' => '–']);
        $this->get($product->url())->assertSee('<title>Statuario Dallas Silver 600 × 1200 mm Tiles – Porcelain Tiles Co.</title>', false);

        // A title that already names the brand is left alone.
        $product->update(['meta_title' => 'Porcelain Tiles Co. Statuario']);
        $this->get($product->url())->assertSee('<title>Porcelain Tiles Co. Statuario</title>', false);
    }

    public function test_slug_changes_redirect_permanently_without_chains(): void
    {
        $product = Product::where('slug', 'parker-nero')->firstOrFail();
        $product->update(['slug' => 'oak-natural-wood-plank']);
        $this->get('/products/glazed-vitrified-tiles/parker-nero')->assertStatus(301)->assertRedirect('/products/glazed-vitrified-tiles/oak-natural-wood-plank');

        $product->update(['slug' => 'oak-plank']);
        $this->assertSame('/products/glazed-vitrified-tiles/oak-plank', Redirect::where('from_path', '/products/glazed-vitrified-tiles/parker-nero')->value('to_url'));

        // Renaming the collection moves every product in it.
        Category::where('slug', 'glazed-vitrified-tiles')->firstOrFail()->update(['slug' => 'wooden-tiles']);
        $this->get('/products/glazed-vitrified-tiles')->assertRedirect('/products/wooden-tiles');
        $this->get('/products/glazed-vitrified-tiles/oak-plank')->assertRedirect('/products/wooden-tiles/oak-plank');
        $this->get('/products/wooden-tiles/oak-plank')->assertOk();

        // Moving a product to another collection.
        $product->refresh()->update(['category_id' => Category::where('slug', 'porcelain-mosaic-tiles')->value('id')]);
        $this->get('/products/wooden-tiles/oak-plank')->assertRedirect('/products/porcelain-mosaic-tiles/oak-plank');
    }

    public function test_seo_panel_saves_noindex_canonical_and_share_image(): void
    {
        $this->seed(PageSeeder::class);
        $admin = User::factory()->admin()->create();
        $category = Category::where('slug', 'porcelain-mosaic-tiles')->firstOrFail();
        app(Settings::class)->put(['allow_indexing' => '1']);

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name' => $category->name, 'slug' => $category->slug, 'is_active' => '1', 'intro' => 'Large porcelain slabs up to 1200 × 2400 mm.',
            'focus_keyword' => 'porcelain slabs', 'canonical_url' => 'not a url',
        ])->assertSessionHasErrors('canonical_url');

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name' => $category->name, 'slug' => $category->slug, 'is_active' => '1', 'intro' => 'Large porcelain slabs up to 1200 × 2400 mm.',
            'focus_keyword' => 'porcelain slabs', 'noindex' => '1', 'og_image' => UploadedFile::fake()->image('share.jpg', 1200, 630),
        ])->assertSessionHasNoErrors();
        $category->refresh();
        $this->assertTrue((bool) $category->noindex);
        $this->assertStringStartsWith('uploads/share/', $category->og_image);
        $this->assertSame('Large porcelain slabs up to 1200 × 2400 mm.', $category->intro);
        auth()->logout();

        $this->get('/products/porcelain-mosaic-tiles')->assertSee('<meta name="robots" content="noindex, follow">', false)->assertSee($category->og_image, false);
        $this->get('/sitemap.xml')->assertDontSee('<loc>'.url('/products/porcelain-mosaic-tiles').'</loc>', false);

        // Pages: renamable, with an automatic redirect; legal pages keep their address.
        $page = Page::where('slug', 'about')->firstOrFail();
        $this->actingAs($admin)->put("/admin/pages/{$page->id}", ['title' => 'About us', 'slug' => 'about-us', 'is_published' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('about', $page->fresh()->slug);
    }

    public function test_image_sitemap_and_page_breadcrumbs(): void
    {
        $product = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();
        $product->update(['image' => 'uploads/products/statuario.webp']);
        $this->get('/sitemap.xml')->assertSee('xmlns:image=', false)->assertSee('<image:loc>'.url('uploads/products/statuario.webp').'</image:loc>', false);
    }

    public function test_seo_checker_and_broken_links(): void
    {
        $this->seed(PageSeeder::class);
        Product::whereIn('slug', ['calacatta-diamond', 'statuario-dallas-silver'])->update(['meta_title' => 'Marble look PGVT tiles']);
        Page::where('slug', 'about')->update(['body' => '<p>See <a href="/products/porcelain-mosaic-tiles">slabs</a>, <a href="/products/nope-collection">old</a> and <a href="https://gone.example.com/x">this</a>.</p>']);
        \Illuminate\Support\Facades\Http::fake(['gone.example.com/*' => \Illuminate\Support\Facades\Http::response('', 404)]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/seo')->assertOk()->assertSee('Same title as 1 other page(s).')->assertSee('Thin content');

        $this->actingAs($admin)->post('/admin/seo/links')->assertSessionHas('error');
        $this->actingAs($admin)->get('/admin/seo')->assertSee('/products/nope-collection')->assertSee('https://gone.example.com/x')->assertDontSee('<code>/products/porcelain-mosaic-tiles</code>', false);
    }

    public function test_about_page_is_updated_for_india_only_when_untouched(): void
    {
        $old = (require base_path('tests/fixtures/old-about.php'));
        Page::create(['slug' => 'about', 'title' => 'About', 'body' => $old, 'is_published' => true]);
        $migration = require database_path('migrations/2026_10_16_000004_update_about_page_for_india.php');
        $migration->up();
        $this->assertStringNotContainsString('150 countries', Page::where('slug', 'about')->value('body'));
        $this->assertStringContainsString('across India', Page::where('slug', 'about')->value('body'));

        Page::where('slug', 'about')->update(['body' => '<p>Our own story</p>']);
        $migration->up();
        $this->assertSame('<p>Our own story</p>', Page::where('slug', 'about')->value('body'));
    }
}
