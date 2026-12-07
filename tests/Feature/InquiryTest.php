<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->product = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();
    }

    public function test_b2b_product_page_has_an_inquiry_button_and_no_cart(): void
    {
        $this->get($this->product->url())->assertOk()
            ->assertSee('data-inquiry="'.$this->product->id.'"', false)
            ->assertSee('id="inquiry"', false)
            ->assertSee('Step 1 of 4')
            ->assertDontSee('Add to enquiry cart')
            ->assertDontSee('name="qty"', false);
        $this->get('/products')->assertDontSee('cart.add', false)->assertSee('data-inquiry=', false);
        $this->get('/enquiry-cart')->assertStatus(301)->assertRedirect('/products');
    }

    public function test_new_visitor_starts_at_step_1_and_the_lead_is_saved_there(): void
    {
        $this->postJson('/inquiry/start', ['product_id' => $this->product->id])->assertOk()->assertJson(['step' => 1, 'product' => 'Statuario Dallas Silver'])
            ->assertJsonPath('sizes.0', '600 × 1200 mm');
        $this->assertSame(0, Lead::count());

        $step1 = $this->postJson('/inquiry/contact', ['contact' => '98250 12345', 'country' => 'IN', 'product_id' => $this->product->id, 'size' => '300 × 600 mm'] + $this->formGuard())
            ->assertOk()->assertJson(['step' => 2]);

        // Saved at Step 1: customer + inquiry exist even if the pop-up is closed now.
        $lead = Lead::firstOrFail();
        $this->assertSame($step1->json('reference'), $lead->reference);
        $this->assertSame('+919825012345', $lead->phone);
        $this->assertSame('300 × 600 mm', $lead->items->first()->pack);
        $this->assertSame(1, Customer::count());

        $url = '/inquiry/'.$lead->reference;
        $token = $step1->json('token');
        $this->postJson($url, ['token' => $token, 'step' => 2, 'quantity' => 750, 'unit' => 'sq m', 'size' => '600 × 1200 mm', 'when' => 'Within 1 month'])->assertJson(['step' => 3]);
        $this->postJson($url, ['token' => $token, 'step' => 3])->assertJson(['step' => 4]); // skipped (nothing sent)
        $this->postJson($url, ['token' => $token, 'step' => 4, 'name' => 'Ravi Shah', 'company' => 'Shah Ceramics', 'business_type' => 'dealer', 'city' => 'Surat'])->assertJson(['step' => 'done']);

        $lead->refresh();
        $this->assertSame('750 sq m', $lead->details['answers']['Quantity']);
        $this->assertSame('Within 1 month', $lead->details['answers']['Needed']);
        $this->assertSame('600 × 1200 mm', $lead->items->first()->pack);
        $this->assertSame(750, $lead->items->first()->quantity);
        $this->assertSame('Shah Ceramics', $lead->company);
        $this->assertSame(4, $lead->steps_completed);
        $this->assertSame('Ravi Shah', $lead->customer->name);

        // Another visitor can't add answers to this inquiry.
        $this->postJson($url, ['token' => 'wrong', 'step' => 2, 'quantity' => 1])->assertForbidden();
    }

    public function test_known_visitor_skips_step_1_and_repeat_clicks_continue_the_same_inquiry(): void
    {
        $this->postJson('/inquiry/contact', ['contact' => 'buyer@example.com', 'product_id' => $this->product->id] + $this->formGuard())->assertOk();

        $again = $this->postJson('/inquiry/start', ['product_id' => $this->product->id])->assertOk()->assertJson(['step' => 2, 'known' => true]);
        $this->assertSame(1, Lead::count());
        $this->assertSame(Lead::first()->reference, $again->json('reference'));

        $other = Product::where('slug', 'parker-nero')->firstOrFail();
        $this->postJson('/inquiry/start', ['product_id' => $other->id])->assertJson(['step' => 2]);
        $this->assertSame(2, Lead::count());
    }

    public function test_bad_contact_is_rejected_with_a_message(): void
    {
        $this->postJson('/inquiry/contact', ['contact' => '123', 'product_id' => $this->product->id] + $this->formGuard())
            ->assertStatus(422)->assertJsonValidationErrors('contact');
        $this->assertSame(0, Lead::count());
    }
}
