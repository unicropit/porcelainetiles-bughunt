<?php

namespace Tests\Feature;

use App\Mail\LinkOpenedAlert;
use App\Models\Customer;
use App\Models\Event;
use App\Models\LinkOpen;
use App\Models\Product;
use App\Models\TrackedLink;
use App\Models\User;
use App\Models\Visit;
use App\Models\Visitor;
use App\Support\Tracker;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrackedLinkTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';

    private User $sales;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->sales = User::factory()->sales()->create(['email' => 'sales@unicrop.test']);
        $this->customer = Customer::create(['name' => 'Kiran Desai', 'phone' => '98980 12345', 'phone_key' => '9898012345']);
    }

    public function test_customer_page_form_does_not_leak_an_enquiry_id(): void
    {
        \App\Models\Lead::create(['reference' => 'UB2600001', 'customer_id' => $this->customer->id, 'type' => 'quote', 'name' => 'Kiran']);

        $this->actingAs($this->sales)->get("/admin/customers/{$this->customer->id}")
            ->assertOk()
            ->assertDontSee('name="lead_id"', false);
    }

    private function makeLink(array $overrides = []): TrackedLink
    {
        $product = Product::where('slug', 'statuario-dallas-silver')->first();

        $this->actingAs($this->sales)->post('/admin/links', array_merge([
            'customer_id' => $this->customer->id,
            'target' => 'product:'.$product->id,
            'channel' => 'whatsapp',
            'expires_days' => 30,
        ], $overrides))->assertRedirect();

        auth()->logout();

        return TrackedLink::latest('id')->firstOrFail();
    }

    public function test_sales_creates_a_personal_link_with_share_buttons(): void
    {
        $link = $this->makeLink();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', $link->code);
        $this->assertSame('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver', $link->target_path);
        $this->assertSame('Statuario Dallas Silver', $link->label);
        $this->assertTrue($link->expires_at->between(now()->addDays(29), now()->addDays(31)));

        $this->actingAs($this->sales)->get("/admin/links/{$link->id}")
            ->assertOk()
            ->assertSee($link->url())
            ->assertSee('https://wa.me/919898012345?text=', false)
            ->assertSee('sms:+919898012345', false)
            ->assertSee('Hello Kiran, here are the details of Statuario Dallas Silver');

        $this->actingAs($this->sales)->get("/admin/customers/{$this->customer->id}")->assertSee('Links sent')->assertSee('not opened yet');
        $this->assertNull($link->lead_id, 'a link made from the customer page is not tied to an enquiry');
    }

    public function test_viewers_cannot_create_links_and_bad_targets_are_refused(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/links', ['target' => 'page:/', 'channel' => 'sms'])->assertForbidden();
        $this->actingAs($this->sales)->post('/admin/links', ['target' => 'page:/evil', 'channel' => 'sms'])->assertStatus(422);
        $this->actingAs($this->sales)->post('/admin/links', ['target' => 'page:/', 'channel' => 'pigeon'])->assertSessionHasErrors('channel');
        $this->assertSame(0, TrackedLink::count());
    }

    public function test_opening_on_a_new_phone_links_it_to_the_customer_and_alerts_the_sender(): void
    {
        $link = $this->makeLink();

        $response = $this->withHeader('User-Agent', self::UA)->get('/l/'.$link->code);
        $response->assertRedirect(url('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver'));

        $visitor = Visitor::firstOrFail();
        $this->assertSame($this->customer->id, $visitor->customer_id);
        $this->assertSame(['mobile', 'Safari', 'iOS'], [$visitor->device, $visitor->browser, $visitor->os]);

        $visit = Visit::firstOrFail();
        $this->assertSame('whatsapp', $visit->source);
        $this->assertSame('tracked_link', $visit->utm_medium);
        $this->assertSame($link->code, $visit->utm_campaign);

        $event = Event::where('type', 'link_open')->firstOrFail();
        $this->assertSame($link->id, $event->tracked_link_id);

        $open = LinkOpen::firstOrFail();
        $this->assertTrue($open->new_device);
        $this->assertSame(1, $link->fresh()->opens_count);
        Mail::assertSent(LinkOpenedAlert::class, fn ($m) => $m->hasTo('sales@unicrop.test'));

        // Second open: counted, no second email.
        $this->withHeader('User-Agent', self::UA)
            ->withUnencryptedCookies([Tracker::VISITOR_COOKIE => $response->getCookie(Tracker::VISITOR_COOKIE, false)->getValue()])
            ->get('/l/'.$link->code);
        $this->assertSame(2, $link->fresh()->opens_count);
        $this->assertFalse(LinkOpen::latest('id')->first()->new_device);
        Mail::assertSentCount(1);

        // The open shows on the customer's journey.
        $this->actingAs($this->sales)->get("/admin/customers/{$this->customer->id}")
            ->assertSee('Opened tracked link')->assertSee('sent by');
    }

    public function test_link_previews_do_not_count(): void
    {
        $link = $this->makeLink();

        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('/l/'.$link->code)->assertRedirect(url('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver'));

        $this->assertSame(0, $link->fresh()->opens_count);
        $this->assertSame(0, Visitor::count());
        Mail::assertNothingSent();
    }

    public function test_forwarded_link_does_not_steal_another_customers_browser(): void
    {
        $link = $this->makeLink();
        $other = Customer::create(['name' => 'Other', 'phone_key' => '9000000001']);
        $visitor = Visitor::create(['token' => (string) \Illuminate\Support\Str::uuid(), 'customer_id' => $other->id, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->withHeader('User-Agent', self::UA)
            ->withUnencryptedCookies([Tracker::VISITOR_COOKIE => encrypt(\Illuminate\Cookie\CookieValuePrefix::create(Tracker::VISITOR_COOKIE, app('encrypter')->getKey()).$visitor->token, false)])
            ->get('/l/'.$link->code);

        $this->assertSame($other->id, $visitor->fresh()->customer_id);
        $this->assertTrue(LinkOpen::first()->new_device);
    }

    public function test_expired_links_still_open_the_page_but_do_not_attribute(): void
    {
        $link = $this->makeLink();
        $link->update(['expires_at' => now()->subDay()]);

        $this->withHeader('User-Agent', self::UA)->get('/l/'.$link->code)->assertRedirect(url('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver'));

        $this->assertNull(Visitor::first()->customer_id);
        $this->assertTrue(LinkOpen::first()->expired);
        Mail::assertNothingSent();
    }

    public function test_unknown_codes_go_home_and_codes_are_rate_limited(): void
    {
        $this->withHeader('User-Agent', self::UA)->get('/l/doesNotExist1')->assertRedirect(route('home'));

        for ($i = 0; $i < 30; $i++) {
            $this->withHeader('User-Agent', self::UA)->get('/l/guess'.$i);
        }
        $this->withHeader('User-Agent', self::UA)->get('/l/guess99')->assertStatus(429);
    }

    public function test_campaign_links_and_the_report_page(): void
    {
        $this->actingAs($this->sales)->post('/admin/links', [
            'target' => 'page:/products', 'channel' => 'other', 'label' => 'Kharif poster QR', 'expires_days' => 0,
        ])->assertRedirect();
        $campaign = TrackedLink::firstOrFail();
        $this->assertNull($campaign->customer_id);
        $this->assertNull($campaign->expires_at);

        auth()->logout();
        $this->withHeader('User-Agent', self::UA)->get('/l/'.$campaign->code)->assertRedirect(url('/products'));
        $this->assertNull(Visitor::first()->customer_id);

        $this->actingAs($this->sales)->get('/admin/links')->assertOk()->assertSee('Kharif poster QR')->assertSee('Campaign');
        $this->actingAs($this->sales)->get('/admin/links?status=unopened')->assertDontSee('Kharif poster QR');
        $this->actingAs($this->sales)->get('/admin')->assertSee('Recently opened links');

        $this->actingAs($this->sales)->post("/admin/links/{$campaign->id}/expire")->assertRedirect();
        $this->assertTrue($campaign->fresh()->isExpired());
    }
}
