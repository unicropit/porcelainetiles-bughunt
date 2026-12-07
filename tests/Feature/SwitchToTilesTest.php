<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SwitchToTilesTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_10_10_000001_switch_to_porcelain_tiles.php');
    }

    public function test_an_agri_site_becomes_the_tile_site_and_keeps_its_leads(): void
    {
        // A database installed with the old agri-input catalogue.
        $pgrs = Category::create(['name' => 'PGRs', 'slug' => 'pgrs', 'is_active' => true]);
        $old = Product::create(['category_id' => $pgrs->id, 'name' => 'Ultra Gold', 'slug' => 'ultra-gold', 'legacy_id' => 91, 'is_active' => true]);
        $old->variants()->create(['label' => '1 L']);
        $blogCategory = BlogCategory::create(['name' => 'Crop Care', 'slug' => 'crop-care']);
        BlogPost::create(['blog_category_id' => $blogCategory->id, 'title' => 'Paddy tips', 'slug' => 'paddy-tips', 'body' => '<p>x</p>', 'legacy_id' => 7, 'is_published' => true, 'published_at' => now()]);
        Redirect::create(['from_path' => '/shop/pgr', 'to_url' => '/products/pgrs']);
        Page::create(['slug' => 'about', 'title' => 'About Unicrop Biochem', 'body' => '<p>Farm inputs</p>']);
        app(Settings::class)->put(['site_name' => 'Unicrop Biochem', 'hero_title' => 'Shop-style browsing. Wholesale-grade supply.', 'phone_primary' => '+91 90000 00000']);
        $customer = Customer::create(['name' => 'Kiran', 'phone' => '9898012345', 'phone_key' => '9898012345', 'last_lead_at' => now()]);
        $lead = Lead::create(['reference' => 'UB2600001', 'customer_id' => $customer->id, 'type' => 'quote', 'status' => 'new', 'name' => 'Kiran', 'phone' => '9898012345']);
        $lead->items()->create(['product_id' => $old->id, 'product_name' => 'Ultra Gold', 'quantity' => 5]);

        $this->migration()->up();

        $this->assertModelMissing($old);
        $this->assertModelMissing($pgrs);
        $this->assertSame(0, BlogPost::whereNotNull('legacy_id')->count());
        $this->assertSame(0, Redirect::count());
        $this->assertSame(3, Category::count());
        $this->assertSame(39, Product::count());
        $this->assertSame(6, BlogPost::count());
        $this->assertStringContainsString('Morbi', Page::where('slug', 'about')->value('body'));

        // Old wording falls back to the new defaults; the owner's own details stay.
        $this->assertFalse(Setting::where('key', 'site_name')->exists());
        $this->assertSame('Porcelain Tiles Co.', app(Settings::class)->get('site_name'));
        $this->assertSame('+91 90000 00000', app(Settings::class)->get('phone_primary'));

        // Leads are kept, with the product name.
        $item = $lead->items()->first();
        $this->assertNull($item->product_id);
        $this->assertSame('Ultra Gold', $item->product_name);

        $this->get('/')->assertOk()->assertSee('Porcelain Tiles Co.')->assertDontSee('Unicrop');
        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver')->assertOk();

        // Running it again does nothing.
        Product::where('slug', 'calacatta-diamond')->update(['name' => 'Edited']);
        $this->migration()->up();
        $this->assertSame('Edited', Product::where('slug', 'calacatta-diamond')->value('name'));
    }

    public function test_fresh_install_is_left_alone(): void
    {
        $this->migration()->up();

        $this->assertSame(0, Product::count());
    }
}
