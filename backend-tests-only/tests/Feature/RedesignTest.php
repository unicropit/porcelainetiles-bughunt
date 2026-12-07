<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The "Stone & Brass" redesign: theme stylesheet, new home sections, look chips and the calculator link. */
class RedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PageSeeder::class, CatalogSeeder::class]);
    }

    public function test_every_public_page_loads_the_new_theme_and_fonts(): void
    {
        foreach (['/', '/products', '/contact', '/about'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('assets/css/theme-stone.css', false)
                ->assertSee('Cormorant+Garamond', false)
                ->assertDontSee('family=Fraunces', false);
        }
    }

    public function test_home_page_has_the_new_sections_in_order(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder([
            'class="home-stats"',
            'id="categories"',
            'id="shop-by"',
            'id="applications"',
            'id="most-inquired"',
            'id="how"',
            'class="dealer-band"',
            'id="callback"',
        ], false);
    }

    public function test_collection_cards_show_photos_and_only_collections_with_designs(): void
    {
        $empty = Category::create(['name' => 'Empty collection', 'slug' => 'empty-collection', 'is_active' => true, 'sort' => 999]);

        $html = $this->get('/')->assertOk()->getContent();
        // Only look inside the collections section: the menu and footer list every collection.
        $start = strpos($html, 'id="categories"');
        $section = substr($html, $start, strpos($html, 'id="shop-by"') - $start);
        $response = new \Illuminate\Testing\TestResponse(response($section));

        foreach (Category::active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get() as $category) {
            if ($category->products_count > 0) {
                $response->assertSee($category->name)->assertSee($category->products_count.' designs');
            }
        }
        $response->assertDontSee('Empty collection');
        $response->assertSee('coll-card__img', false);
    }

    public function test_size_links_use_saved_labels_and_find_designs(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/class="size-link" href="([^"]+)"/', $html, $links);
        $this->assertNotEmpty($links[1], 'The home page shows at least one size link.');

        foreach ($links[1] as $href) {
            $url = html_entity_decode($href);
            $this->get(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY))
                ->assertOk()
                ->assertDontSee('No products found');
        }
    }

    public function test_finish_and_application_links_find_designs(): void
    {
        foreach (['glossy', 'matt'] as $form) {
            $this->get('/products?'.http_build_query(['form' => [$form]]))->assertOk()->assertDontSee('No products found');
        }
        $this->get('/products?'.http_build_query(['crop' => ['Living room']]))->assertOk()->assertDontSee('No products found');
    }

    public function test_look_chips_show_counts_and_filter_the_collection(): void
    {
        $category = Category::where('slug', 'polished-glazed-vitrified-tiles')->firstOrFail();
        $html = $this->get($category->url())->assertOk()->assertSee('class="looks"', false)->getContent();

        preg_match('/>Onyx <span>(\d+)<\/span>/', $html, $onyx);
        $this->assertNotEmpty($onyx, 'An Onyx chip is shown for the PGVT collection.');

        $this->get($category->url().'?q=Onyx')->assertOk()
            ->assertSee('aria-current="true"', false)
            ->assertSee($onyx[1].' '.\Illuminate\Support\Str::plural('product', (int) $onyx[1]));
    }

    public function test_look_chips_are_hidden_when_no_look_matches(): void
    {
        $category = Category::create(['name' => 'Plain test tiles', 'slug' => 'plain-test-tiles', 'is_active' => true, 'sort' => 999]);
        Product::create(['category_id' => $category->id, 'name' => 'Zz Plain One', 'slug' => 'zz-plain-one', 'form' => 'matt', 'is_active' => true]);

        $this->get($category->url())->assertOk()->assertDontSee('class="looks"', false);
    }

    public function test_product_page_links_to_the_box_calculator(): void
    {
        $product = Product::where('slug', 'statuario-dallas-gold')->firstOrFail();

        $this->get($product->url())->assertOk()
            ->assertSee('class="pdp__calc-link"', false)
            ->assertSee('id="calculator"', false);
    }
}
