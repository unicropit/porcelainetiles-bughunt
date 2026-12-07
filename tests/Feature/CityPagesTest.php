<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\CityTemplate;
use App\Models\Lead;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\CitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CityPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->seed(CitySeeder::class);
    }

    public function test_seeded_cities_and_templates(): void
    {
        $this->assertSame(30, City::count());
        $this->assertSame(3, CityTemplate::count());
        foreach (CityTemplate::all() as $t) {
            $this->assertGreaterThanOrEqual(3, count($t->intros));
            $this->assertGreaterThanOrEqual(3, count($t->bodies));
        }
    }

    public function test_city_page_renders_with_products_faqs_schema_and_no_lead_banner(): void
    {
        $this->get('/pgvt-tiles-supplier-in-ahmedabad')->assertOk()
            ->assertSee('<h1 class="page-hero__title">PGVT Tiles Supplier in Ahmedabad</h1>', false)
            ->assertSee('<title>PGVT Tiles Supplier in Ahmedabad | Porcelain Tiles Co.</title>', false)
            ->assertSee('Statuario Dallas Silver')
            ->assertSee('"@type":"Service"', false)->assertSee('"areaServed"', false)->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Do you deliver PGVT Tiles to Ahmedabad?')
            ->assertSee('/pgvt-tiles-supplier-in-gandhinagar', false) // nearby
            ->assertSee('/mosaic-tiles-supplier-in-ahmedabad', false) // other collections
            ->assertDontSee('data-lead-banner', false)
            ->assertDontSee('{city}');
    }

    public function test_variants_differ_between_cities_and_stay_stable(): void
    {
        $intros = collect(['ahmedabad', 'surat', 'mumbai', 'pune', 'delhi', 'jaipur', 'bengaluru', 'kolkata'])
            ->map(fn ($c) => preg_match('/<p class="page-hero__lead">(.*?)<\/p>/s', $this->get("/gvt-tiles-supplier-in-{$c}")->getContent(), $m) ? preg_replace('/Ahmedabad|Surat|Mumbai|Pune|Delhi|Jaipur|Bengaluru|Kolkata|Gujarat|Maharashtra|Rajasthan|Karnataka|West Bengal|\d.*?days?/', '', $m[1]) : '');
        $this->assertGreaterThan(1, $intros->unique()->count());
        $lead = fn () => preg_match('/<p class="page-hero__lead">(.*?)<\/p>/s', $this->get('/gvt-tiles-supplier-in-surat')->getContent(), $m) ? $m[1] : null;
        $this->assertSame($lead(), $lead());
    }

    public function test_invalid_combinations_are_real_404s(): void
    {
        $this->get('/pgvt-tiles-supplier-in-atlantis')->assertNotFound();
        $this->get('/granite-supplier-in-ahmedabad')->assertNotFound();
        City::where('slug', 'surat')->update(['is_active' => false]);
        $this->get('/pgvt-tiles-supplier-in-surat')->assertNotFound();
        CityTemplate::where('slug', 'wall-tiles')->update(['is_active' => false]);
        $this->get('/wall-tiles-supplier-in-ahmedabad')->assertNotFound();
    }

    public function test_hubs_sitemap_footer_and_noindex(): void
    {
        $this->get('/pgvt-tiles-suppliers')->assertOk()->assertSee('PGVT Tiles in Ahmedabad');
        $this->get('/cities')->assertOk()->assertSee('Gujarat')->assertSee('/cities/ahmedabad', false);
        $this->get('/cities/ahmedabad')->assertOk()->assertSee('Mosaic Tiles in Ahmedabad');
        $this->get('/')->assertSee('We supply across India')->assertSee('/cities/mumbai', false);

        City::where('slug', 'patna')->update(['noindex' => true]);
        $sitemap = $this->get('/sitemap-cities.xml')->assertOk();
        $sitemap->assertSee('/pgvt-tiles-supplier-in-ahmedabad', false)->assertSee('/pgvt-tiles-suppliers', false)->assertDontSee('supplier-in-patna', false);
        app(Settings::class)->put(['allow_indexing' => '1']);
        $this->get('/pgvt-tiles-supplier-in-patna')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/robots.txt')->assertSee('sitemap-cities.xml');
    }

    public function test_city_inquiry_records_the_city_and_page(): void
    {
        Mail::fake();
        $this->postJson('/enquiry', ['type' => 'bulk', 'contact' => 'builder@example.com', 'city' => 'Surat', 'state' => 'Gujarat', 'message' => 'PGVT Tiles for a project in Surat.', 'page_url' => url('/pgvt-tiles-supplier-in-surat')] + $this->formGuard())->assertOk();
        $lead = Lead::sole();
        $this->assertSame('Surat', $lead->city);
        $this->assertStringContainsString('supplier-in-surat', $lead->page_url);
    }

    public function test_admin_manages_cities_templates_and_csv_import(): void
    {
        $admin = \App\Models\User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/cities')->assertOk()->assertSee('90 city pages are live')->assertSee('PGVT Tiles');

        $csv = \Illuminate\Http\UploadedFile::fake()->createWithContent('cities.csv', "name,state,delivery_time,nearby,featured\nVapi,Gujarat,2 days,Surat;Nashik,yes\nSurat,Gujarat,1–2 days,,\n");
        $this->actingAs($admin)->post('/admin/cities/import', ['csv' => $csv])->assertSessionHas('status', fn ($m) => str_contains($m, '1 added, 1 updated'));
        $vapi = City::where('slug', 'vapi')->firstOrFail();
        $this->assertSame(['surat', 'nashik'], $vapi->nearby);
        $this->assertTrue($vapi->is_featured);
        $this->assertSame('1–2 days', City::where('slug', 'surat')->value('delivery_time'));
        auth()->logout();
        $this->get('/pgvt-tiles-supplier-in-vapi')->assertOk();

        // Renaming the city and the template keeps old addresses working.
        $this->actingAs($admin)->put("/admin/cities/{$vapi->id}", ['name' => 'Vapi', 'slug' => 'vapi-gujarat', 'state' => 'Gujarat', 'is_active' => '1'])->assertSessionHasNoErrors();
        $t = CityTemplate::where('slug', 'pgvt-tiles')->firstOrFail();
        $this->actingAs($admin)->put("/admin/cities/templates/{$t->id}", [
            'keyword' => 'PGVT Tiles', 'slug' => 'polished-vitrified-tiles', 'is_active' => '1',
            'intros' => ['{keyword} delivered to {city}.', '', ''], 'bodies' => ['<p>Buy {keyword} in {city}.</p><script>x</script>'],
            'faqs' => [['q' => 'Delivery to {city}?', 'a' => 'Yes, {delivery}.']],
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/pgvt-tiles-supplier-in-surat')->assertRedirect('/polished-vitrified-tiles-supplier-in-surat');
        $this->get('/polished-vitrified-tiles-supplier-in-vapi')->assertNotFound();
        $this->get('/pgvt-tiles-supplier-in-vapi')->assertRedirect('/polished-vitrified-tiles-supplier-in-vapi-gujarat'); // straight to the final address, no chain
        $this->get('/polished-vitrified-tiles-supplier-in-vapi-gujarat')->assertOk()->assertSee('PGVT Tiles delivered to Vapi.')->assertSee('Buy PGVT Tiles in Vapi.')->assertDontSee('<script>x</script>', false)->assertSee('Delivery to Vapi?');
    }
}
