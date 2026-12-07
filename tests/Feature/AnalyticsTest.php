<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Models\Visitor;
use App\Support\Analytics;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    /** One visitor with one visit from $source and the given events. */
    private function visitor(string $source, array $types, $when = null, ?string $state = null, ?Product $product = null): Visitor
    {
        $when ??= now()->subDays(2);
        $product ??= Product::where('slug', 'statuario-dallas-silver')->first();
        $visitor = Visitor::create(['token' => (string) Str::uuid(), 'first_seen_at' => $when, 'last_seen_at' => $when, 'first_source' => $source, 'device' => 'mobile']);
        $visit = $visitor->visits()->create(['started_at' => $when, 'last_activity_at' => $when, 'source' => $source, 'pageviews' => count($types), 'device' => 'mobile']);

        foreach ($types as $type) {
            $attrs = ['ref' => (string) Str::ulid(), 'visitor_id' => $visitor->id, 'visit_id' => $visit->id, 'type' => $type, 'created_at' => $when];
            if (in_array($type, ['product_view', 'add_to_cart', 'whatsapp_click'], true)) {
                $attrs['product_id'] = $product->id;
                $attrs['duration'] = $type === 'product_view' ? 60 : null;
            }
            if ($type === 'search') {
                $attrs['value'] = 'humic';
            }
            if ($type === 'lead') {
                $customer = Customer::create(['name' => 'C'.(++$this->n), 'phone_key' => '90000000'.str_pad((string) $this->n, 2, '0', STR_PAD_LEFT)]);
                $lead = Lead::create(['reference' => 'UB26'.str_pad((string) $this->n, 5, '0', STR_PAD_LEFT), 'customer_id' => $customer->id, 'visitor_id' => $visitor->id, 'type' => 'quote', 'name' => $customer->name, 'state' => $state, 'created_at' => $when]);
                $lead->forceFill(['created_at' => $when])->save();
                $lead->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 10]);
                $attrs['lead_id'] = $lead->id;
                $visitor->update(['customer_id' => $customer->id]);
            }
            Event::create($attrs);
        }

        return $visitor;
    }

    private function scenario(): void
    {
        $this->visitor('google', ['page_view', 'product_view', 'add_to_cart', 'lead'], state: 'Gujarat');
        $this->visitor('google', ['page_view', 'product_view', 'search']);
        $this->visitor('whatsapp', ['product_view', 'whatsapp_click', 'lead'], state: 'Gujarat');
        $this->visitor('direct', ['page_view']);
        // Outside the default 30-day window
        $this->visitor('facebook', ['page_view', 'lead'], now()->subDays(60), 'Punjab');
    }

    public function test_kpis_funnel_and_sources_agree_for_the_period(): void
    {
        $this->scenario();
        $a = Analytics::forRange('30');

        $k = $a->kpis();
        $this->assertSame(4, $k['visitors']);
        $this->assertSame(2, $k['leads']);
        $this->assertSame(50.0, $k['conversion']);
        $this->assertSame(1, $k['cart_adds']);
        $this->assertSame(1, $k['whatsapp']);

        $this->assertSame([4, 3, 2, 2], array_column($a->funnel(), 'count'));

        $sources = $a->sources()->keyBy('source');
        $this->assertSame(2, $sources['google']['visitors']);
        $this->assertSame(1, $sources['google']['leads']);
        $this->assertSame(100.0, $sources['whatsapp']['conversion']);
        $this->assertArrayNotHasKey('facebook', $sources->all());

        $product = $a->products()->first();
        $this->assertSame('Statuario Dallas Silver', $product['product']->name);
        $this->assertSame(3, $product['views']);
        $this->assertSame(2, $product['enquiries']);
        $this->assertSame(20, $product['qty']);
        $this->assertSame(60, $product['avg_seconds']);

        $this->assertSame('Gujarat', $a->locations()['states']->first()->place);
        $this->assertSame(2, (int) $a->locations()['states']->first()->n);
        $this->assertSame('humic', $a->searches()->first()->term);
        $this->assertSame(4, collect($a->daily())->sum('visitors'));
        $this->assertCount(30, $a->daily());
    }

    public function test_previous_period_and_deltas(): void
    {
        $this->scenario();
        $a = Analytics::forRange('90');
        $this->assertSame(3, $a->kpis()['leads']);
        $this->assertSame(90, $a->days());
        $this->assertTrue($a->previous()->to->lt($a->from));

        $this->assertSame(100.0, Analytics::delta(4, 2));
        $this->assertSame(-50.0, Analytics::delta(1, 2));
        $this->assertNull(Analytics::delta(3, 0));
        $this->assertSame(0.0, Analytics::delta(0, 0));
    }

    public function test_custom_range_is_clamped_and_reversed_ranges_are_fixed(): void
    {
        $a = Analytics::forRange('custom', now()->addDays(5)->toDateString(), now()->subDays(3)->toDateString());
        $this->assertTrue($a->from->lte($a->to));

        $b = Analytics::forRange('custom', '2026-01-01', '2099-01-01');
        $this->assertTrue($b->to->lte(CarbonImmutable::today()->endOfDay()));

        $c = Analytics::forRange('custom', 'not-a-date', 'nope');
        $this->assertSame(30, $c->days());
    }

    public function test_page_renders_for_every_role_and_every_range(): void
    {
        $this->scenario();
        $viewer = User::factory()->create();

        foreach (['today', '7', '30', '90', '365'] as $range) {
            $this->actingAs($viewer)->get('/admin/analytics?range='.$range)->assertOk();
        }

        $this->actingAs($viewer)->get('/admin/analytics')
            ->assertSee('Visitors per day')
            ->assertSee('Funnel')
            ->assertSee('Statuario Dallas Silver')
            ->assertSee('Gujarat')
            ->assertSee('Hot right now')
            ->assertSee('“humic”', false)
            ->assertSee('data-tip-label="Polished Glazed Vitrified Tiles (PGVT) · 3 viewers"', false);

        $this->actingAs($viewer)->get('/admin/analytics?range=custom&from=2026-01-01&to=2026-02-01')->assertOk();
    }

    public function test_empty_database_renders_without_errors(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/analytics')->assertOk()->assertSee('No product activity in this period.');
    }

    public function test_csv_exports(): void
    {
        $this->scenario();
        $user = User::factory()->sales()->create();

        $csv = $this->actingAs($user)->get('/admin/analytics/export/products?range=30')->assertOk()->streamedContent();
        $this->assertStringContainsString('"Statuario Dallas Silver","Polished Glazed Vitrified Tiles (PGVT)",3,3,60,1,1,2,20', $csv);

        $this->assertStringContainsString('google,2,2,1,50', $this->actingAs($user)->get('/admin/analytics/export/sources')->streamedContent());
        $this->assertStringContainsString('Gujarat,2', $this->actingAs($user)->get('/admin/analytics/export/locations')->streamedContent());
        $this->assertStringContainsString('Date,Visitors,Enquiries', $this->actingAs($user)->get('/admin/analytics/export/daily')->streamedContent());
        $this->actingAs($user)->get('/admin/analytics/export/nope')->assertNotFound();
    }

    public function test_hot_and_silent_customers(): void
    {
        $recent = $this->visitor('google', ['product_view', 'add_to_cart', 'lead'], now()->subDay());
        $old = $this->visitor('google', ['product_view', 'lead'], now()->subDays(30));
        Customer::find($old->customer_id)->update(['last_lead_at' => now()->subDays(30)]);
        Customer::find($recent->customer_id)->update(['last_lead_at' => now()->subDay()]);

        $hot = Analytics::hotCustomers();
        $this->assertSame($recent->customer_id, $hot->first()['customer']->id);
        $this->assertSame(16, $hot->first()['score']);

        $silent = Analytics::silentCustomers();
        $this->assertSame([$old->customer_id], $silent->pluck('id')->all());
    }
}
