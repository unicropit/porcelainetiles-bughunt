<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSectionsTest extends TestCase
{
    use RefreshDatabase;

    private Product $tile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->tile = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();
    }

    public function test_product_page_shows_the_tile_sections(): void
    {
        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver')->assertOk()
            ->assertSee('Polished Glazed Vitrified Tiles')                           // hero badge
            ->assertSee('< 0.05%')->assertSee('Water absorption')                      // hero figure
            ->assertSee('id="benefits"', false)->assertSee('Almost no water absorption')
            ->assertSee('id="usage"', false)->assertSee('How to install Statuario Dallas Silver')->assertSee('Use tile adhesive')
            ->assertSee('Coverage per box')->assertSee('1.44')
            ->assertSee('Catalogue &amp; technical documents', false)->assertSee('data-context="Document request: Product catalogue"', false)
            ->assertSee('Get factory prices for your next project')->assertSee('GST invoice')
            ->assertSee('data-pnav', false);

        // A product without sections still shows the simple page.
        $this->tile->update(['sections' => null]);
        $this->get($this->tile->url())->assertOk()->assertDontSee('id="benefits"', false)->assertSee('Get factory prices for your next project');
    }

    public function test_admin_edits_sections_and_keeps_pictures(): void
    {
        $admin = User::factory()->admin()->create();
        $this->tile->update(['sections' => array_merge($this->tile->sections, ['science_image' => 'uploads/products/statuario-room.webp'])]);

        $this->actingAs($admin)->get("/admin/products/{$this->tile->id}/edit")->assertOk()
            ->assertSee('Product page sections')->assertSee('Installation &amp; coverage', false)->assertSee('value="Almost no water absorption"', false);

        $sections = $this->tile->sections;
        $sections['kb_card1_title'] = 'Zero water absorption';
        $sections['dl_card2_url'] = 'javascript:alert(1)';
        unset($sections['science_image']);
        $this->put("/admin/products/{$this->tile->id}", [
            'name' => $this->tile->name, 'slug' => $this->tile->slug, 'category_id' => $this->tile->category_id, 'is_active' => '1',
            'sections_form' => '1', 'sections' => $sections,
        ])->assertSessionHasNoErrors();

        $fresh = $this->tile->fresh();
        $this->assertSame('Zero water absorption', $fresh->sections['kb_card1_title']);
        $this->assertArrayNotHasKey('dl_card2_url', $fresh->sections);             // only http(s) links
        $this->assertSame('uploads/products/statuario-room.webp', $fresh->sections['science_image']); // picture kept

        // Saving without the sections part of the form (e.g. older browser tab) never wipes them.
        $this->put("/admin/products/{$this->tile->id}", ['name' => $fresh->name, 'slug' => $fresh->slug, 'category_id' => $fresh->category_id, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Zero water absorption', $fresh->fresh()->sections['kb_card1_title']);
    }
}
