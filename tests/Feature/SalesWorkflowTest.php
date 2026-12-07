<?php

namespace Tests\Feature;

use App\Mail\FollowUpDigest;
use App\Mail\QuoteResponded;
use App\Models\Customer;
use App\Models\Event;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\TrackedLink;
use App\Models\User;
use App\Models\Visitor;
use App\Support\FollowUpReminders;
use App\Support\LeadScore;
use App\Support\Money;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->sales = User::factory()->sales()->create(['email' => 'sales@unicrop.test']);
        $customer = Customer::create(['name' => 'Kiran Desai', 'phone' => '9898012345', 'phone_key' => '9898012345', 'last_lead_at' => now()]);
        $this->lead = Lead::create(['reference' => 'UB2600001', 'customer_id' => $customer->id, 'type' => 'quote', 'status' => 'new', 'name' => 'Kiran Desai', 'phone' => '9898012345', 'city' => 'Rajkot', 'state' => 'Gujarat']);
        $product = Product::where('slug', 'statuario-dallas-silver')->first();
        $this->lead->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'pack' => '5 kg', 'quantity' => 20]);
    }

    // ---- Lead scoring

    public function test_score_follows_the_rules_and_cools_off(): void
    {
        $customer = $this->lead->customer;
        $visitor = Visitor::create(['token' => (string) Str::uuid(), 'customer_id' => $customer->id, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        $v1 = $visitor->visits()->create(['started_at' => now()->subDays(3), 'last_activity_at' => now()->subDays(3)]);
        $v2 = $visitor->visits()->create(['started_at' => now()->subDay(), 'last_activity_at' => now()->subDay()]);
        foreach ([['product_view', 90], ['product_view', 10], ['add_to_cart', null], ['whatsapp_click', null]] as [$type, $duration]) {
            Event::create(['ref' => (string) Str::ulid(), 'visitor_id' => $visitor->id, 'visit_id' => $v2->id, 'type' => $type, 'duration' => $duration, 'created_at' => now()->subDay()]);
        }

        // long view 10 + 2 views 4 + cart 15 + whatsapp 25 + return visit 40 + lead 30 + quote lead 10 = 134 → capped at 100
        $this->assertSame(100, LeadScore::refresh($customer));
        $this->assertSame('hot', $customer->fresh()->temperature());

        // A month of silence halves it (and old events drop out of the 30-day window)
        $this->travel(40)->days();
        $customer->update(['last_lead_at' => now()->subDays(40)]);
        $this->assertSame(0, LeadScore::refresh($customer));
    }

    public function test_score_updates_when_a_known_customer_acts_on_the_site(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/129.0');
        $response = $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver');
        Visitor::first()->update(['customer_id' => $this->lead->customer_id]);

        $this->withCredentials()->withUnencryptedCookies(['ub_vid' => $response->getCookie('ub_vid', false)->getValue()])
            ->postJson('/inquiry/start', ['product_id' => Product::where('slug', 'statuario-dallas-silver')->value('id')]);

        $this->assertGreaterThan(0, $this->lead->customer->fresh()->score);
    }

    // ---- Follow-ups

    public function test_follow_up_schedule_complete_snooze_and_reminders(): void
    {
        $this->actingAs($this->sales)->post("/admin/leads/{$this->lead->id}/follow-ups", [
            'due_date' => today()->toDateString(), 'due_time' => '09:00', 'channel' => 'call', 'note' => 'Discuss 25 kg price', 'user_id' => $this->sales->id,
        ])->assertRedirect();
        $f = FollowUp::firstOrFail();
        $this->assertSame($this->sales->id, $f->user_id);

        $this->actingAs($this->sales)->get('/admin/follow-ups')->assertOk()->assertSee('Discuss 25 kg price');
        $this->actingAs($this->sales)->get('/admin')->assertSee('Your follow-ups due today');

        $this->assertSame(1, FollowUpReminders::send());
        Mail::assertSent(FollowUpDigest::class, fn ($m) => $m->hasTo('sales@unicrop.test'));
        $this->assertSame(0, FollowUpReminders::send(), 'reminded only once');

        $this->actingAs($this->sales)->post("/admin/follow-ups/{$f->id}/snooze", ['days' => 2]);
        $this->assertTrue($f->fresh()->due_at->isAfter(now()->addDay()));

        $this->actingAs($this->sales)->post("/admin/follow-ups/{$f->id}/done", ['outcome' => 'Will order next week']);
        $this->assertNotNull($f->fresh()->done_at);
        $this->assertSame('contacted', $this->lead->fresh()->status);
        $this->assertStringContainsString('Will order next week', $this->lead->notes()->first()->body);

        $this->actingAs(User::factory()->create())->post("/admin/leads/{$this->lead->id}/follow-ups", ['due_date' => today()->toDateString(), 'channel' => 'call'])->assertForbidden();
        $this->actingAs($this->sales)->post("/admin/leads/{$this->lead->id}/follow-ups", ['due_date' => now()->subWeek()->toDateString(), 'channel' => 'call'])->assertSessionHasErrors('due_date');
    }

    // ---- Pipeline

    public function test_pipeline_board_and_lost_reason(): void
    {
        $this->actingAs($this->sales)->get('/admin/pipeline')->assertOk()->assertSee('Kiran Desai')->assertSee('Statuario Dallas Silver');

        $this->actingAs($this->sales)->put("/admin/leads/{$this->lead->id}", ['status' => 'lost', 'lost_reason' => 'Price too high']);
        $this->assertSame('Price too high', $this->lead->fresh()->lost_reason);

        $this->actingAs($this->sales)->put("/admin/leads/{$this->lead->id}", ['status' => 'contacted', 'lost_reason' => 'x']);
        $this->assertNull($this->lead->fresh()->lost_reason);
    }

    // ---- Quotations

    private function makeQuote(): Quotation
    {
        $this->actingAs($this->sales)->get('/admin/quotations/create?lead='.$this->lead->id)
            ->assertOk()->assertSee('Statuario Dallas Silver')->assertSee('value="5 kg"', false);

        $this->actingAs($this->sales)->post('/admin/quotations', [
            'lead_id' => $this->lead->id,
            'customer_name' => 'Kiran Desai',
            'customer_gst' => '24abcde1234f1z5',
            'discount' => 1000,
            'shipping' => 500,
            'lines' => [
                ['product_id' => Product::where('slug', 'statuario-dallas-silver')->value('id'), 'description' => 'Statuario Dallas Silver', 'pack' => '5 kg', 'quantity' => 20, 'unit' => 'bags', 'unit_price' => 1250, 'gst_percent' => 18],
                ['description' => 'Technical visit', 'quantity' => 1, 'unit_price' => 1000, 'gst_percent' => 5],
                ['description' => ''],
            ],
        ])->assertRedirect();

        return Quotation::firstOrFail();
    }

    public function test_quotation_totals_numbering_and_pdf(): void
    {
        $q = $this->makeQuote();

        $this->assertMatchesRegularExpression('#^Q/\d{2}-0001$#', $q->number);
        $this->assertSame(32, strlen($q->token));
        $this->assertCount(2, $q->items);
        $this->assertSame(26000.0, $q->subtotal);
        // GST: (25000×18% + 1000×5%) = 4550, reduced by the discount share 25000/26000 → 4375
        $this->assertSame(4375.0, $q->tax);
        $this->assertSame(29875.0, $q->total);
        $this->assertSame(['18' => 4326.92, '5' => 48.08], $q->taxBreakdown());
        $this->assertSame('24ABCDE1234F1Z5', $q->customer_gst);
        $this->assertSame('₹29,875.00', Money::inr($q->total));
        $this->assertSame('₹12,34,567.50', Money::inr(1234567.5));

        $pdf = $this->actingAs($this->sales)->get("/admin/quotations/{$q->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Drafts aren't public
        auth()->logout();
        $this->get('/quote/'.$q->token)->assertNotFound();
    }

    public function test_send_accept_flow(): void
    {
        $q = $this->makeQuote();

        $this->actingAs($this->sales)->post("/admin/quotations/{$q->id}/send", ['channel' => 'whatsapp'])->assertRedirect();
        $link = TrackedLink::firstOrFail();
        $this->assertSame('/quote/'.$q->token, $link->target_path);
        $this->assertSame('sent', $q->fresh()->status);
        $this->assertSame('quoted', $this->lead->fresh()->status);
        auth()->logout();

        // Customer opens the tracked link → quote page
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone) Safari/604.1');
        $this->get('/l/'.$link->code)->assertRedirect(url('/quote/'.$q->token));
        $this->get('/quote/'.$q->token)->assertOk()->assertSee('₹29,875.00')->assertSee('Accept quotation')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame('viewed', $q->fresh()->status);
        $this->assertTrue(Event::where('type', 'quote_view')->where('value', $q->number)->exists());
        $this->get('/quote/'.$q->token.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->post('/quote/'.$q->token.'/respond', ['answer' => 'accept', 'note' => 'Deliver by 10th'])->assertRedirect();
        $q->refresh();
        $this->assertSame('accepted', $q->status);
        $this->assertSame('won', $this->lead->fresh()->status);
        Mail::assertSent(QuoteResponded::class, fn ($m) => $m->hasTo('sales@unicrop.test'));

        // No second answer, and no editing an answered quote
        $this->post('/quote/'.$q->token.'/respond', ['answer' => 'decline'])->assertSessionHas('quote_message');
        $this->assertSame('accepted', $q->fresh()->status);
        $this->actingAs($this->sales)->put("/admin/quotations/{$q->id}", ['customer_name' => 'X', 'lines' => [['description' => 'a']]])->assertStatus(422);

        // Duplicate makes a fresh draft
        $this->actingAs($this->sales)->post("/admin/quotations/{$q->id}/duplicate")->assertRedirect();
        $this->assertSame('draft', Quotation::latest('id')->first()->status);
        $this->assertStringEndsWith('-0002', Quotation::latest('id')->first()->number);
    }

    public function test_expired_quotes_cannot_be_accepted(): void
    {
        $q = $this->makeQuote();
        $q->update(['status' => 'sent', 'valid_until' => now()->subDay()]);
        auth()->logout();

        $this->get('/quote/'.$q->token)->assertOk()->assertSee('Expired')->assertDontSee('Accept quotation');
        $this->post('/quote/'.$q->token.'/respond', ['answer' => 'accept'])->assertSessionHas('quote_message');
        $this->assertNotSame('accepted', $q->fresh()->status);
        $this->assertNull($q->fresh()->responded_at);
    }

    public function test_viewers_cannot_create_quotes_and_quotes_list(): void
    {
        $this->makeQuote();
        $viewer = User::factory()->create();

        $this->actingAs($viewer)->get('/admin/quotations')->assertOk()->assertSee('Kiran Desai');
        $this->actingAs($viewer)->get('/admin/quotations/create')->assertForbidden();
        $this->actingAs($this->sales)->get("/admin/leads/{$this->lead->id}")->assertSee('Quotations')->assertSee('Follow-ups');
    }

    // ---- Gap fixes

    public function test_product_faqs_and_crop_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'statuario-dallas-silver')->first();

        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'name' => $product->name, 'slug' => $product->slug, 'category_id' => $product->category_id, 'is_active' => '1',
            'crops' => 'Clean room, Laboratory',
            'faqs' => [['q' => 'Is it acid resistant?', 'a' => 'Yes, class UA.'], ['q' => '', 'a' => '']],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->assertCount(1, $product->fresh()->faqList());
        $this->get('/products/polished-glazed-vitrified-tiles/statuario-dallas-silver')->assertSee('Is it acid resistant?')->assertSee('"@type":"FAQPage"', false);

        $this->get('/products/polished-glazed-vitrified-tiles')->assertSee('Clean room'); // application facet
        $this->get('/products?crop[]=Clean room')->assertSee('Statuario Dallas Silver')->assertSee('1 product')->assertDontSee('Parker Nero');
    }

    public function test_form_start_is_recorded_and_abandoned_forms_are_counted(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/129.0');
        $token = $this->get('/contact')->getCookie('ub_vid', false)->getValue();

        $this->withCredentials()->withUnencryptedCookies(['ub_vid' => $token])->post('/t', ['type' => 'form_start', 'href' => 'contact', 'page' => '/contact'])->assertNoContent();
        $this->assertSame('contact', Event::where('type', 'form_start')->value('value'));

        $forms = \App\Support\Analytics::forRange('7')->forms();
        $this->assertSame(['started' => 1, 'sent' => 0, 'abandoned' => 1], $forms);
    }

    public function test_customers_list_shows_and_filters_score(): void
    {
        $this->lead->customer->update(['score' => 72]);

        $this->actingAs($this->sales)->get('/admin/customers?temp=hot')->assertOk()->assertSee('Kiran Desai')->assertSee('72');
        $this->actingAs($this->sales)->get('/admin/customers?temp=cold')->assertDontSee('Kiran Desai');
    }

    public function test_analytics_products_by_state(): void
    {
        $rows = \App\Support\Analytics::forRange('7')->productsByState();
        $this->assertSame('Gujarat', $rows->first()->place);
        $this->assertSame('Statuario Dallas Silver', $rows->first()->product);

        $this->actingAs($this->sales)->get('/admin/analytics')->assertOk()->assertSee('Products asked about, by state');
    }

    public function test_daily_command_runs(): void
    {
        $this->artisan('unicrop:daily')->assertSuccessful();
        $this->actingAs(User::factory()->admin()->create())->post('/admin/system/daily')->assertSessionHas('status');
    }
}
