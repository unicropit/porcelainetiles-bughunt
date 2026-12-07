<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupportDeskTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->customer = Customer::create(['name' => 'Ravi Shah', 'email' => 'ravi@example.com', 'phone' => '+919825012345', 'phone_key' => '9825012345']);
    }

    public function test_sales_replies_to_an_inquiry_and_the_customer_sees_it(): void
    {
        $lead = Lead::create(['reference' => 'TL2600001', 'customer_id' => $this->customer->id, 'type' => 'product', 'status' => 'new', 'email' => 'ravi@example.com', 'details' => ['answers' => ['Quantity' => '750 sq m']], 'steps_completed' => 2]);
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales)->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('750 sq m')->assertSee('Conversation with the customer');
        $this->actingAs($sales)->post("/admin/leads/{$lead->id}/reply", ['body' => 'Ex-factory price is ₹42 per sq ft.'])->assertSessionHas('status');

        $this->assertSame('contacted', $lead->fresh()->status);
        $this->assertSame('staff', $lead->messages()->value('author'));
        $this->assertSame('sent', NotificationLog::where('event', 'inquiry.staff_reply')->value('status'));
        $this->actingAs($sales)->get("/admin/leads/{$lead->id}")->assertSee('Ex-factory price is ₹42 per sq ft.');

        // Viewers can read but not reply.
        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($viewer)->post("/admin/leads/{$lead->id}/reply", ['body' => 'x'])->assertForbidden();
    }

    public function test_tickets_can_be_answered_assigned_and_closed(): void
    {
        $ticket = Ticket::create(['reference' => 'TK2600001', 'customer_id' => $this->customer->id, 'subject' => 'Broken boxes in dispatch', 'category' => 'quality', 'status' => 'open', 'last_reply_at' => now()]);
        $ticket->messages()->create(['customer_id' => $this->customer->id, 'author' => 'customer', 'body' => 'Three boxes arrived broken.']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/tickets')->assertOk()->assertSee('TK2600001')->assertSee('Ravi Shah');
        $this->actingAs($admin)->get("/admin/tickets/{$ticket->id}")->assertOk()->assertSee('Three boxes arrived broken.');
        $this->actingAs($admin)->post("/admin/tickets/{$ticket->id}/reply", ['body' => 'We will replace them.'])->assertSessionHas('status');

        $ticket->refresh();
        $this->assertSame('answered', $ticket->status);
        $this->assertSame($admin->id, $ticket->assigned_to);
        $this->assertSame(1, NotificationLog::where('event', 'ticket.staff_reply')->count());

        $this->actingAs($admin)->put("/admin/tickets/{$ticket->id}", ['status' => 'closed', 'assigned_to' => $admin->id]);
        $this->assertSame('closed', $ticket->fresh()->status);
        $this->actingAs($admin)->get('/admin/tickets?status=closed')->assertSee('TK2600001');
        $this->actingAs($admin)->get('/admin/messages-sent')->assertOk()->assertSee('ravi@example.com');
    }

    public function test_admin_sends_a_sign_in_link_and_customer_list_sorts_by_last_visit(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get("/admin/customers/{$this->customer->id}")->assertOk()->assertSee('Send sign-in link')->assertSee('Activity, last 30 days');
        $this->actingAs($admin)->post("/admin/customers/{$this->customer->id}/sign-in-link")->assertSessionHas('status');
        $this->assertSame('account.sign_in_link', NotificationLog::value('event'));

        $this->actingAs($admin)->get('/admin/customers')->assertOk()->assertSee('Last on site first');
        $this->actingAs($admin)->get('/admin/customers?sort=score&account=verified&active=7')->assertOk();
    }

    public function test_mobile_only_customer_gets_a_link_to_send_on_whatsapp(): void
    {
        $customer = Customer::create(['phone' => '+919812345678', 'phone_key' => '9812345678']);
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->post("/admin/customers/{$customer->id}/sign-in-link")->assertSessionHas('sign_in_link');
        $link = session('sign_in_link');
        $this->assertStringContainsString('/login/link/'.$customer->id, $link);
        $this->actingAs($admin)->get("/admin/customers/{$customer->id}")->assertOk()->assertSee('Send on WhatsApp');
        $this->assertSame(0, NotificationLog::count());
    }
}
