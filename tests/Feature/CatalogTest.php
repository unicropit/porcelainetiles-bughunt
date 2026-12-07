<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_import_creates_all_categories_and_products_once(): void
    {
        $this->assertSame(3, Category::count());
        $this->assertSame(39, Product::count());
        $this->assertSame(10, Product::whereHas('category', fn ($q) => $q->where('slug', 'porcelain-mosaic-tiles'))->count());
        $this->assertSame(0, Product::where('is_active', false)->count());

        // Running it again changes nothing and keeps admin edits.
        Product::where('slug', 'calacatta-diamond')->update(['name' => 'Edited name']);
        $this->seed(CatalogSeeder::class);
        $this->assertSame(39, Product::count());
        $this->assertSame('Edited name', Product::where('slug', 'calacatta-diamond')->value('name'));
    }

    public function test_use_case_images_are_added_to_existing_products_once(): void
    {
        $tile = Product::where('slug', 'jeff-lewis-black')->firstOrFail();
        $tile->images()->where('path', 'like', '%mockup%')->delete();
        $tile->images()->create(['path' => 'products/owner-upload.jpg', 'alt' => 'Owner photo', 'sort' => 0]);

        $migration = require database_path('migrations/2026_10_18_000001_add_use_case_images.php');
        $migration->up();
        $migration->up();

        $paths = $tile->images()->orderBy('sort')->pluck('path');
        $this->assertSame('assets/tiles/porcious/jeff-lewis-black-room-1.webp', $paths[0]);
        $this->assertSame('assets/tiles/porcious/jeff-lewis-black-mockup-floor.webp', $paths[1]);
        $this->assertSame('assets/tiles/porcious/jeff-lewis-black-mockup-wall.webp', $paths[2]);
        $this->assertSame('products/owner-upload.jpg', $paths->last());
        $this->assertSame(1, $paths->filter(fn ($p) => str_contains($p, 'mockup-wall'))->count());
        $paths->reject(fn ($p) => str_starts_with($p, 'products/'))->each(fn ($p) => $this->assertFileExists(base_path($p)));
    }

    public function test_import_brings_sizes_specs_and_seo(): void
    {
        $tile = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();

        $this->assertSame('glossy', $tile->form);
        $this->assertSame(['600 × 1200 mm', '600 × 600 mm', '300 × 600 mm', '303 × 303 mm mosaic (48 × 48 mm chips)'], $tile->variants->pluck('label')->all());
        $this->assertStringContainsString('&lt; 0.05%', htmlspecialchars(html_entity_decode($tile->composition)));
        $this->assertStringContainsString('Glossy / Polished &amp; Silk Satin', $tile->composition);
        $this->assertNotEmpty($tile->faqs);

        // Catalogue images: a tile face as the main image, room photos and the other faces in the gallery.
        $this->assertStringStartsWith('assets/tiles/porcious/statuario-dallas-silver-', $tile->image);
        $this->assertFileExists(base_path($tile->image));
        $this->assertGreaterThanOrEqual(8, $tile->images()->count());
        $this->assertStringContainsString('room', $tile->images()->orderBy('sort')->value('path'));
        $tile->images->each(fn ($image) => $this->assertFileExists(base_path($image->path)));
        $this->assertSame(0, Product::whereNull('image')->count());

        // Every product has a unique title and description short enough for Google.
        $titles = Product::pluck('meta_title');
        $this->assertSame($titles->count(), $titles->unique()->count());
        $this->assertLessThanOrEqual(65, $titles->map(fn ($t) => mb_strlen($t))->max());
        $this->assertLessThanOrEqual(155, Product::pluck('meta_description')->map(fn ($t) => mb_strlen($t))->max());
    }

    public function test_listing_category_search_and_filters(): void
    {
        $this->get('/products')->assertOk()->assertSee('39 products');
        $this->get('/products/glazed-vitrified-tiles')->assertOk()->assertSee('Parker Nero')->assertSee('Stucco Grey')->assertSee('9 products');
        $this->get('/products?q=statuario')->assertOk()->assertSee('Statuario Dallas Silver')->assertDontSee('Parker Gris');
        $this->get('/products/glazed-vitrified-tiles?form[]=carving')->assertOk()->assertSee('Parker Nero')->assertDontSee('Stucco Grey');
        $this->get('/products?size[]=300+%C3%97+600+mm')->assertOk()->assertSee('Statuario Ripon-EDL')->assertDontSee('Parker Crema');
        $this->get('/products?crop[]=Shower+floor')->assertOk()->assertSee('Hexagon 1&quot; Mosaic White', false)->assertDontSee('Parker Nero');
        app(Settings::class)->put(['allow_indexing' => '1']);
        $this->get('/products?sort=name&page=2')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/products/glazed-vitrified-tiles')->assertSee('"@type":"CollectionPage"', false)->assertSee('"@type":"ItemList"', false);
        $this->get('/products/nope')->assertNotFound();
    }

    public function test_hidden_products_and_categories_are_not_public(): void
    {
        Product::where('slug', 'livana-grey')->update(['is_active' => false]);
        $this->get('/products/polished-glazed-vitrified-tiles/livana-grey')->assertNotFound();

        Category::where('slug', 'polished-glazed-vitrified-tiles')->update(['is_active' => false]);
        $this->get('/products/polished-glazed-vitrified-tiles')->assertNotFound();
        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver')->assertNotFound();
        $this->get('/products?q=statuario')->assertDontSee('Statuario Dallas Silver');
    }

    public function test_product_page_shows_details_and_whatsapp(): void
    {
        app(Settings::class)->put(['whatsapp_number' => '919000000000']);

        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver')
            ->assertOk()
            ->assertSee('Statuario Dallas Silver')
            ->assertSee('600 × 1200 mm')
            ->assertSee('Water absorption')
            ->assertSee('Living room')
            ->assertSee('Coverage per box')
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('https://wa.me/919000000000?text=', false)
            ->assertSee('Related products');
    }

    public function test_old_slugs_redirect_permanently(): void
    {
        Product::where('slug', 'parker-nero')->update(['legacy_slug' => 'oak-wooden-tiles-old']);

        $this->get('/product/oak-wooden-tiles-old')
            ->assertStatus(301)
            ->assertRedirect('/products/glazed-vitrified-tiles/parker-nero');
    }

    public function test_search_suggest_returns_json(): void
    {
        $this->getJson('/search/suggest?q=parker')
            ->assertOk()
            ->assertJsonPath('items.0.category', 'Glazed Vitrified Tiles (GVT)')
            ->assertJsonCount(3, 'items');

        $this->getJson('/search/suggest?q=h')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_home_shows_featured_products_and_category_counts(): void
    {
        $this->get('/')->assertOk()->assertSee('Most inquired by dealers &amp; builders', false)->assertSee('20 designs')->assertSee('Find the right tile for the space');
    }

    public function test_sitemap_lists_products(): void
    {
        Product::where('slug', 'livana-grey')->update(['is_active' => false]);

        $this->get('/sitemap.xml')->assertOk()->assertSee('/products/glazed-vitrified-tiles/parker-nero', false)->assertDontSee('/products/polished-glazed-vitrified-tiles/livana-grey', false);
    }

    public function test_contact_page_knows_the_product(): void
    {
        $this->get('/contact?product=parker-nero')->assertOk()->assertSee('Enquiry for')->assertSee('Parker Nero');
    }
}
