<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLeadsTest extends TestCase
{
    use RefreshDatabase;

    private function makeLead(array $attrs = []): Lead
    {
        $customer = Customer::create(['name' => 'Asha Rao', 'phone' => '9876501234', 'phone_key' => '9876501234', 'leads_count' => 1, 'first_source' => 'quote']);

        $lead = Lead::create(array_merge([
            'reference' => 'UB2600001', 'customer_id' => $customer->id, 'type' => 'quote', 'status' => 'new',
            'name' => 'Asha Rao', 'phone' => '9876501234', 'city' => 'Pune', 'message' => '=HYPERLINK("http://evil")',
        ], $attrs));
        $lead->items()->create(['product_name' => 'Ultra Gold', 'pack' => '1 L', 'quantity' => 20]);

        return $lead;
    }

    public function test_all_roles_can_view_but_only_admin_and_sales_can_work_leads(): void
    {
        $lead = $this->makeLead();
        $viewer = User::factory()->create();
        $sales = User::factory()->sales()->create();

        $this->actingAs($viewer)->get('/admin/leads')->assertOk()->assertSee('UB2600001');
        $this->actingAs($viewer)->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('Ultra Gold')->assertDontSee('Add note');
        $this->actingAs($viewer)->put("/admin/leads/{$lead->id}", ['status' => 'won'])->assertForbidden();

        $this->actingAs($sales)->put("/admin/leads/{$lead->id}", ['status' => 'contacted', 'assigned_to' => $sales->id])->assertRedirect();
        $this->assertSame('contacted', $lead->fresh()->status);
        $this->assertNotNull($lead->fresh()->contacted_at);
        $this->assertSame($sales->id, $lead->fresh()->assigned_to);

        $this->actingAs($sales)->post("/admin/leads/{$lead->id}/notes", ['body' => 'Sent quotation'])->assertRedirect();
        $this->actingAs($sales)->get("/admin/leads/{$lead->id}")->assertSee('Sent quotation');

        $this->actingAs($sales)->delete("/admin/leads/{$lead->id}")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete("/admin/leads/{$lead->id}")->assertRedirect('/admin/leads');
        $this->assertModelMissing($lead);
    }

    public function test_filters_and_spam_tab(): void
    {
        $this->makeLead();
        Lead::create(['reference' => 'UB2600002', 'type' => 'callback', 'status' => 'spam', 'name' => 'Bot']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/leads')->assertSee('UB2600001')->assertDontSee('UB2600002');
        $this->actingAs($admin)->get('/admin/leads?status=spam')->assertSee('UB2600002')->assertDontSee('UB2600001');
        $this->actingAs($admin)->get('/admin/leads?q=ultra')->assertSee('UB2600001');
        $this->actingAs($admin)->get('/admin/leads?q=01234')->assertSee('UB2600001');
        $this->actingAs($admin)->get('/admin/leads?type=dealer')->assertDontSee('UB2600001');
    }

    public function test_csv_export_neutralises_formulas(): void
    {
        $this->makeLead();
        $csv = $this->actingAs(User::factory()->sales()->create())->get('/admin/leads/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('UB2600001', $csv);
        $this->assertStringContainsString('Ultra Gold (1 L) x20', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_customer_pages_and_dashboard(): void
    {
        $lead = $this->makeLead();
        $user = User::factory()->sales()->create();

        $this->actingAs($user)->get('/admin/customers?q=asha')->assertOk()->assertSee('Asha Rao');
        $this->actingAs($user)->get("/admin/customers/{$lead->customer_id}")->assertOk()->assertSee('UB2600001')->assertSee('Requested in enquiries')->assertSee('Ultra Gold');
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Latest enquiries')->assertSee('UB2600001');
    }
}
