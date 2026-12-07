<?php

namespace Tests\Feature;

use App\Mail\LeadReceived;
use App\Mail\NewLeadAlert;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Support\Settings;
use App\Support\SpamGuard;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LeadCaptureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        app(Settings::class)->put(['email_sales' => 'sales@unicrop.test', 'send_customer_confirmation' => '1']);
    }

    /** Hidden fields a real browser sends (form rendered 10 seconds ago). */
    private function guard(): array
    {
        return $this->formGuard();
    }

    private function person(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ramesh Patel',
            'company' => 'Patel Agro',
            'phone' => '+91 98250 12345',
            'email' => 'Ramesh@Example.com',
            'city' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
        ], $overrides, $this->guard());
    }

    public function test_contact_form_takes_one_mobile_or_email_and_stays_on_the_page(): void
    {
        $product = Product::where('slug', 'statuario-dallas-silver')->first();

        $response = $this->postJson('/enquiry', ['contact' => '98250 12345', 'country' => 'IN', 'type' => 'product', 'product_id' => $product->id, 'page_url' => url('/contact')] + $this->guard());
        $response->assertOk()->assertJson(['ok' => true])->assertJsonStructure(['message', 'reference', 'account']);

        $lead = Lead::firstOrFail();
        $this->assertSame('+919825012345', $lead->phone);
        $this->assertSame('IN', $lead->country_code);
        $this->assertNull($lead->name);
        $this->assertSame('Statuario Dallas Silver', $lead->items->first()->product_name);
        $this->assertSame($response->json('reference'), $lead->reference);

        $customer = Customer::firstOrFail();
        $this->assertSame($customer->id, $lead->customer_id);
        $this->assertSame(1, $customer->leads_count);
        Mail::assertSent(NewLeadAlert::class, fn ($m) => $m->hasTo('sales@unicrop.test'));

        // Without JavaScript: back to the same page with the message.
        $this->from('/contact')->post('/enquiry', ['contact' => 'buyer@example.com', 'message' => 'Price list please'] + $this->guard())
            ->assertRedirect('/contact#contact')->assertSessionHas('form_ok');
        $this->assertSame('buyer@example.com', Lead::latest('id')->first()->email);
        Mail::assertSent(LeadReceived::class, fn ($m) => $m->hasTo('buyer@example.com'));
    }

    public function test_business_inquiry_and_lead_banner_are_their_own_lead_types(): void
    {
        $this->postJson('/business-inquiry', ['contact' => '501234567', 'country' => 'AE', 'company' => 'Gulf Tiles LLC', 'business_type' => 'dealer', 'message' => 'Container of PGVT'] + $this->guard())->assertOk();
        $this->postJson('/get-offers', ['contact' => 'offers@example.com', 'page' => '/products'] + $this->guard())->assertOk()
            ->assertCookie(\App\Support\CustomerSession::CONTACT_COOKIE, '1', false);

        $business = Lead::where('type', 'business')->firstOrFail();
        $this->assertSame('+971501234567', $business->phone);
        $this->assertSame('dealer', $business->business_type);
        $this->assertSame('Gulf Tiles LLC', $business->company);
        $this->assertStringContainsString('/products', Lead::where('type', 'banner')->value('message'));
        $this->assertSame(2, Customer::count());
    }

    public function test_phone_numbers_are_checked_per_country(): void
    {
        $this->postJson('/callback', ['contact' => '12345', 'country' => 'IN'] + $this->guard())->assertStatus(422)->assertJsonValidationErrors('contact');
        $this->postJson('/callback', ['contact' => '5123456789', 'country' => 'IN'] + $this->guard())->assertStatus(422); // Indian mobiles start 6–9
        $this->postJson('/callback', ['contact' => 'someone@mailinator.com'] + $this->guard())->assertStatus(422);
        $this->postJson('/callback', ['contact' => '+91 98765 43210', 'country' => 'IN'] + $this->guard())->assertOk();
        $this->assertSame('+919876543210', Lead::firstOrFail()->phone);
    }

    public function test_contact_form_validation(): void
    {
        $this->post('/enquiry', ['type' => 'contact', 'contact' => '', 'pincode' => '12', 'gst_number' => 'X'] + $this->guard())
            ->assertSessionHasErrors(['contact', 'pincode', 'gst_number']);
        $this->post('/enquiry', ['contact' => 'abc'] + $this->guard())->assertSessionHasErrors('contact');
        $this->post('/enquiry', $this->person(['type' => 'hacker', 'message' => 'Hi']))->assertSessionHasErrors('type');
        $this->assertSame(0, Lead::count());
    }

    public function test_repeat_enquiries_join_the_same_customer(): void
    {
        $product = Product::where('slug', 'parker-nero')->first();

        $this->post('/enquiry', $this->person(['type' => 'dealer', 'message' => 'Want dealership', 'gst_number' => '24abcde1234f1z5']));
        $this->post('/enquiry', $this->person(['type' => 'contact', 'message' => 'Price?', 'product_id' => $product->id, 'phone' => '09825012345', 'email' => '', 'name' => 'R. Patel']));
        $this->post('/callback', ['name' => 'Ramesh', 'phone' => '98250-12345', 'preferred_time' => 'Evening (4–7)'] + $this->guard());

        $this->assertSame(1, Customer::count());
        $customer = Customer::first();
        $this->assertSame(3, $customer->leads_count);
        $this->assertSame('24ABCDE1234F1Z5', $customer->gst_number);
        $this->assertEqualsCanonicalizing(['dealer', 'product', 'callback'], Lead::pluck('type')->all());
        $this->assertSame('Parker Nero', Lead::where('type', 'product')->first()->items->first()->product_name);
    }

    public function test_spam_is_stored_quietly_without_customer_or_email(): void
    {
        // Bot filled the honeypot
        $this->from('/contact')->post('/enquiry', array_merge($this->person(['type' => 'contact', 'message' => 'Buy now']), ['website' => 'http://spam.example']))
            ->assertRedirect('/contact#contact');
        // Bot posted instantly
        $this->post('/callback', ['name' => 'Bot', 'phone' => '9999999999', '_ts' => SpamGuard::token()]);
        // Bot skipped the form entirely
        $this->post('/callback', ['name' => 'Bot', 'phone' => '9999999999']);

        $this->assertSame(3, Lead::where('status', 'spam')->count());
        $this->assertSame(0, Customer::count());
        Mail::assertNothingSent();
    }

    public function test_newsletter_signup_is_deduplicated(): void
    {
        $this->post('/newsletter', ['email' => 'News@Example.com'] + $this->guard())->assertSessionHas('newsletter');
        $this->post('/newsletter', ['email' => 'news@example.com'] + $this->guard());

        $this->assertSame(1, Lead::where('type', 'newsletter')->count());
        Mail::assertNothingSent();
    }

    public function test_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/callback', ['name' => 'A', 'phone' => '98250'.str_pad((string) $i, 5, '0')] + $this->guard());
        }
        $this->post('/callback', ['name' => 'A', 'phone' => '9825099999'] + $this->guard())->assertStatus(429);
    }

    public function test_old_thank_you_page_goes_home(): void
    {
        $this->get('/thank-you')->assertRedirect('/');
    }

    public function test_mail_failure_does_not_lose_the_lead(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->postJson('/callback', ['name' => 'Asha', 'contact' => '9876501234'] + $this->guard())->assertOk();
        $this->assertSame(1, Lead::where('status', 'new')->count());
    }
}
