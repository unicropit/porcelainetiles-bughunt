<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Models\Visitor;
use App\Support\Settings;
use App\Support\SpamGuard;
use App\Support\Tracker;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Mobile Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->withHeader('User-Agent', self::UA);
    }

    /** Browse like a browser that keeps its cookies. */
    private function browse(string $url, array $cookies = [])
    {
        return $this->withUnencryptedCookies($cookies)->get($url);
    }

    private function visitorCookie($response): string
    {
        return $response->getCookie(Tracker::VISITOR_COOKIE, false)->getValue();
    }

    public function test_first_visit_creates_visitor_visit_and_page_view_with_attribution(): void
    {
        $response = $this->withHeader('Referer', 'https://www.google.com/search?q=humic')
            ->get('/?utm_source=Facebook&utm_medium=cpc&utm_campaign=kharif')
            ->assertOk()
            ->assertSee('name="ub-track"', false);

        $response->assertCookie(Tracker::VISITOR_COOKIE);
        $visitor = Visitor::firstOrFail();
        $this->assertSame('facebook', $visitor->first_source);
        $this->assertSame(['mobile', 'Chrome', 'Android'], [$visitor->device, $visitor->browser, $visitor->os]);
        $this->assertSame(1, $visitor->visits_count);

        $visit = Visit::firstOrFail();
        $this->assertSame('kharif', $visit->utm_campaign);
        $this->assertStringContainsString('google.com', $visit->referrer);
        $this->assertSame('page_view', Event::firstOrFail()->type);
    }

    public function test_product_category_and_search_views_are_typed(): void
    {
        $token = $this->visitorCookie($this->get('/'));
        $cookies = [Tracker::VISITOR_COOKIE => $token];

        $this->browse('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver', $cookies);
        $this->browse('/products/glazed-vitrified-tiles', $cookies);
        $this->browse('/products?q=humic', $cookies);

        $this->assertSame(1, Visitor::count());
        $this->assertSame(['page_view', 'product_view', 'category_view', 'search'], Event::orderBy('id')->pluck('type')->all());
        $this->assertSame(Product::where('slug', 'statuario-dallas-silver')->value('id'), Event::where('type', 'product_view')->value('product_id'));
        $this->assertSame('humic', Event::where('type', 'search')->value('value'));
        $this->assertSame(4, Visitor::first()->pageviews_count);
    }

    public function test_visit_cookie_groups_pages_and_idle_gap_starts_a_new_visit(): void
    {
        $first = $this->get('/');
        $cookies = [
            Tracker::VISITOR_COOKIE => $this->visitorCookie($first),
            Tracker::VISIT_COOKIE => $first->getCookie(Tracker::VISIT_COOKIE, false)->getValue(),
        ];

        $this->browse('/products', $cookies);
        $this->assertSame(1, Visit::count());

        $this->travel(45)->minutes();
        $this->browse('/contact', $cookies);
        $this->assertSame(2, Visit::count());
        $this->assertSame(2, Visitor::first()->visits_count);
    }

    public function test_beacon_updates_time_and_scroll_and_records_clicks(): void
    {
        $response = $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver');
        $token = $this->visitorCookie($response);
        $ref = Event::where('type', 'product_view')->value('ref');
        $product = Product::where('slug', 'statuario-dallas-silver')->first();

        $this->withUnencryptedCookies([Tracker::VISITOR_COOKIE => $token])
            ->post('/t', ['ref' => $ref, 'duration' => 95, 'scroll' => 80])->assertNoContent();
        // Values only ever grow, and are capped.
        $this->withUnencryptedCookies([Tracker::VISITOR_COOKIE => $token])
            ->post('/t', ['ref' => $ref, 'duration' => 20, 'scroll' => 400]);

        $event = Event::where('ref', $ref)->first();
        $this->assertSame(95, $event->duration);
        $this->assertSame(100, $event->scroll);

        $this->withUnencryptedCookies([Tracker::VISITOR_COOKIE => $token])
            ->post('/t', ['type' => 'whatsapp_click', 'product' => $product->id, 'href' => 'https://wa.me/91900', 'page' => '/products/polished-glazed-vitrified-tiles/statuario-dallas-silver']);
        $this->assertSame($product->id, Event::where('type', 'whatsapp_click')->value('product_id'));

        // Server-only types can't be faked, and strangers without a token change nothing.
        $this->withUnencryptedCookies([Tracker::VISITOR_COOKIE => $token])->post('/t', ['type' => 'lead']);
        $this->unencryptedCookies = [];
        $this->defaultCookies = [];
        $this->post('/t', ['ref' => $ref, 'duration' => 3000])->assertNoContent();
        $this->assertSame(0, Event::where('type', 'lead')->count());
        $this->assertSame(95, Event::where('ref', $ref)->value('duration'));
    }

    public function test_enquiry_links_the_whole_history_and_return_visits_to_the_customer(): void
    {
        $token = $this->visitorCookie($this->get('/products/glazed-vitrified-tiles/parker-nero'));
        $cookies = [Tracker::VISITOR_COOKIE => $token];
        $product = Product::where('slug', 'parker-nero')->first();

        $this->withCredentials()->withUnencryptedCookies($cookies)->postJson('/inquiry/start', ['product_id' => $product->id])->assertJson(['step' => 1]);
        $this->withCredentials()->withUnencryptedCookies($cookies)->postJson('/inquiry/contact', [
            'contact' => '9825012345', 'country' => 'IN', 'product_id' => $product->id, ...$this->formGuard(),
        ])->assertOk()->assertJson(['step' => 2]);

        $lead = Lead::firstOrFail();
        $visitor = Visitor::firstOrFail();
        $this->assertSame($lead->customer_id, $visitor->customer_id);
        $this->assertSame($visitor->id, $lead->visitor_id);
        $this->assertSame(['product_view', 'inquiry_open', 'lead'], Event::orderBy('id')->pluck('type')->all());

        // Days later, same browser
        $this->travel(6)->days();
        $this->browse('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver', $cookies);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get("/admin/customers/{$lead->customer_id}")
            ->assertOk()
            ->assertSee('Website journey')
            ->assertSee('Parker Nero')
            ->assertSee('Statuario Dallas Silver')
            ->assertSee('Submitted enquiry')
            ->assertSee('returning visitor');

        $this->actingAs($admin)->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('What they did before enquiring')->assertSee('Opened an inquiry');
    }

    public function test_bots_admins_opt_outs_and_disabled_tracking_are_not_recorded(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')->get('/');
        $this->assertSame(0, Visitor::count());

        $this->withHeader('User-Agent', self::UA);
        $this->actingAs(User::factory()->admin()->create())->get('/');
        $this->assertSame(0, Visitor::count());
        auth()->logout();

        $this->withUnencryptedCookies([Tracker::CONSENT_COOKIE => 'no'])->get('/')->assertOk()->assertDontSee('name="ub-track"', false);
        $this->assertSame(0, Visitor::count());

        app(Settings::class)->put(['tracking_enabled' => '0']);
        $this->get('/products');
        $this->assertSame(0, Visitor::count());
    }

    public function test_consent_banner_shows_until_a_choice_is_made(): void
    {
        $this->get('/')->assertSee('data-consent', false);
        $this->withUnencryptedCookies([Tracker::CONSENT_COOKIE => 'yes'])->get('/')->assertDontSee('data-consent hidden', false);
    }

    public function test_admin_visitor_pages(): void
    {
        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver');
        $visitor = Visitor::first();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->get('/admin/visitors')->assertOk()->assertSee('Visitor #'.$visitor->id)->assertSee('Statuario Dallas Silver');
        $this->actingAs($viewer)->get("/admin/visitors/{$visitor->id}")->assertOk()->assertSee('Viewed')->assertSee('Statuario Dallas Silver');
        $this->actingAs($viewer)->get('/admin')->assertOk()->assertSee('Most viewed products');

        $customer = Customer::create(['name' => 'Known', 'phone_key' => '9000000000']);
        $visitor->update(['customer_id' => $customer->id]);
        $this->actingAs($viewer)->get("/admin/visitors/{$visitor->id}")->assertRedirect("/admin/customers/{$customer->id}");
    }
}
