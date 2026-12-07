<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LinkController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\TicketController;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Tool;
use App\Mcp\ToolError;
use App\Mcp\ToolGroup;
use App\Models\Customer;
use App\Models\Event;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\Quotation;
use App\Models\Ticket;
use App\Models\TrackedLink;
use App\Models\User;
use App\Models\Visitor;
use App\Support\Journey;
use App\Support\LeadScore;
use App\Support\Settings;

/** Sales CRM: leads, follow-ups, customers, quotations, support tickets, tracked links, visitors and messages sent. */
class SalesTools extends ToolGroup
{
    public static function tools(): array
    {
        return [...self::leads(), ...self::followUps(), ...self::customers(), ...self::quotations(), ...self::tickets(), ...self::links(), ...self::visitors()];
    }

    /** @return list<Tool> */
    private static function leads(): array
    {
        return [
            Tool::read('list_leads', 'Leads (inquiries) newest first, 30 per page. Without status, spam is left out.', [
                'q' => Schema::string('Search reference, name, company, phone, email, city or product'),
                'status' => Schema::enum([...array_keys(Lead::STATUSES), 'all'], 'Status filter'),
                'type' => Schema::enum(array_keys(Lead::TYPES), 'Lead type (which form)'),
                'from' => Schema::string('Created on or after YYYY-MM-DD'),
                'to' => Schema::string('Created on or before YYYY-MM-DD'),
                'mine' => Schema::bool('Only leads assigned to me'),
                'page' => Schema::page(),
            ], [], function (array $a, User $user) {
                $status = $a['status'] ?? null;
                $page = Lead::query()
                    ->search($a['q'] ?? null)
                    ->when($status === 'spam', fn ($q) => $q->where('status', 'spam'))
                    ->when($status && $status !== 'spam' && $status !== 'all', fn ($q) => $q->where('status', $status))
                    ->when(! $status || $status === 'all', fn ($q) => $q->where('status', '!=', 'spam'))
                    ->when($a['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
                    ->when($a['mine'] ?? false, fn ($q) => $q->where('assigned_to', $user->id))
                    ->when($a['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($a['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
                    ->with(['items:id,lead_id,product_name', 'assignee:id,name'])
                    ->latest()->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn (Lead $l) => self::leadRow($l)) + [
                    'counts_by_status' => Lead::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                ];
            }),

            Tool::read('get_lead', 'One lead with everything on its page: contact details, products asked about, notes, messages with the customer, follow-ups, quotations, the customer\'s score and recent website journey.', [
                'lead' => Schema::ref('Lead id or reference (e.g. UB1234)'),
            ], ['lead'], function (array $a) {
                $lead = self::find(Lead::class, $a['lead'], ['reference'], ['items', 'notes.user:id,name', 'messages.user:id,name', 'customer', 'assignee:id,name', 'followUps.user:id,name', 'quotations']);
                $visitorIds = $lead->visitor_id ? [$lead->visitor_id] : [];

                return Present::model($lead, [
                    'type_label' => $lead->typeLabel(),
                    'status_label' => $lead->statusLabel(),
                    'location' => $lead->location(),
                    'whatsapp_url' => $lead->whatsappUrl(),
                    'admin_url' => route('admin.leads.show', $lead),
                    'assignee' => $lead->assignee,
                    'customer' => $lead->customer ? self::customerRow($lead->customer) : null,
                    'items' => $lead->items->map->only(['product_id', 'product_name', 'pack', 'quantity', 'notes']),
                    'notes' => $lead->notes->map(fn ($n) => ['id' => $n->id, 'by' => $n->user?->name, 'body' => $n->body, 'at' => $n->created_at]),
                    'messages' => $lead->messages->map(fn ($m) => ['id' => $m->id, 'from' => $m->author, 'by' => $m->user?->name, 'body' => $m->body, 'at' => $m->created_at, 'read_at' => $m->read_at]),
                    'follow_ups' => $lead->followUps->map(fn ($f) => self::followUpRow($f)),
                    'quotations' => $lead->quotations->map(fn ($q) => self::quotationRow($q)),
                    'journey_stats' => Journey::stats($visitorIds),
                    'recent_visits' => Journey::visits($visitorIds, 5, $lead->created_at),
                    'interests' => Journey::interests($visitorIds, 5),
                ], ['user_agent']);
            }),

            new Tool('update_lead', 'Change a lead\'s status (moving it on from "new" marks it contacted), who it is assigned to, or the lost reason. Only the fields you send change.', [
                'lead' => Schema::ref('Lead id or reference'),
                'status' => Schema::enum(array_keys(Lead::STATUSES), 'New status'),
                'assigned_to' => Schema::int('Team member id (see list_users / get_lead); 0 = nobody'),
                'lost_reason' => Schema::string('Why it was lost (status lost)', 255),
            ], ['lead'], function (array $a, User $user) {
                $lead = self::find(Lead::class, $a['lead'], ['reference']);
                $input = self::merge(['status' => $lead->status, 'assigned_to' => $lead->assigned_to, 'lost_reason' => $lead->lost_reason], $a, ['status', 'assigned_to', 'lost_reason']);
                $input['assigned_to'] = $input['assigned_to'] ?: null;

                return self::done(self::call($user, LeadController::class, 'update', $input, ['lead' => $lead]), ['lead' => self::leadRow($lead->fresh())]);
            }, self::SALES),

            new Tool('add_lead_note', 'Add an internal note to a lead (only the team sees it).', [
                'lead' => Schema::ref('Lead id or reference'),
                'body' => Schema::string('Note text', 5000),
            ], ['lead', 'body'], function (array $a, User $user) {
                $lead = self::find(Lead::class, $a['lead'], ['reference']);

                return self::done(self::call($user, LeadController::class, 'note', ['body' => $a['body']], ['lead' => $lead]));
            }, self::SALES),

            new Tool('reply_to_lead', 'Reply to the customer on an inquiry: shown in their account, emailed to them and sent on WhatsApp when the API is set up. Confirm the wording with the user first.', [
                'lead' => Schema::ref('Lead id or reference'),
                'body' => Schema::string('Reply text (plain text)', 5000),
            ], ['lead', 'body'], function (array $a, User $user) {
                $lead = self::find(Lead::class, $a['lead'], ['reference']);

                return self::done(self::call($user, LeadController::class, 'reply', ['body' => $a['body']], ['lead' => $lead]));
            }, self::SALES, notifies: true),

            new Tool('delete_lead', 'Delete a lead permanently (with its notes, messages and items). Prefer status lost or spam. Confirm with the user first.', [
                'lead' => Schema::ref('Lead id or reference'),
            ], ['lead'], function (array $a, User $user) {
                $lead = self::find(Lead::class, $a['lead'], ['reference']);

                return self::done(self::call($user, LeadController::class, 'destroy', [], ['lead' => $lead]));
            }, destructive: true),

            Tool::read('export_leads_csv', 'Leads as CSV text (the panel\'s Export button), with the same filters as list_leads.', [
                'q' => Schema::string('Search'),
                'status' => Schema::enum([...array_keys(Lead::STATUSES), 'all'], 'Status filter'),
                'type' => Schema::enum(array_keys(Lead::TYPES), 'Lead type'),
                'from' => Schema::string('From YYYY-MM-DD'),
                'to' => Schema::string('To YYYY-MM-DD'),
            ], [], function (array $a, User $user) {
                $filters = array_filter(collect($a)->only(['q', 'status', 'type', 'from', 'to'])->all(), fn ($v) => $v !== null && $v !== '');
                $result = self::call($user, LeadController::class, 'export', $filters, [], 'GET');
                ob_start();
                $result['response']->sendContent();

                return ['csv' => ltrim((string) ob_get_clean(), "\xEF\xBB\xBF")];
            }, self::SALES),
        ];
    }

    /** @return list<Tool> */
    private static function followUps(): array
    {
        return [
            Tool::read('list_follow_ups', 'Open follow-ups (overdue, today, upcoming) and the last ones done.', [
                'who' => Schema::enum(['mine', 'all'], 'Mine (default) or the whole team\'s'),
            ], [], function (array $a, User $user) {
                $mine = ($a['who'] ?? 'mine') === 'mine';
                $base = fn () => FollowUp::open()
                    ->with(['lead:id,reference,name,company,phone,status', 'customer:id,name,phone', 'user:id,name'])
                    ->when($mine, fn ($q) => $q->where('user_id', $user->id))
                    ->orderBy('due_at');
                $rows = fn ($q) => $q->get()->map(fn ($f) => self::followUpRow($f))->all();

                return [
                    'overdue' => $rows($base()->where('due_at', '<', now()->startOfDay())),
                    'today' => $rows($base()->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()])),
                    'upcoming' => $rows($base()->where('due_at', '>', now()->endOfDay())->limit(50)),
                    'done_recently' => $rows(FollowUp::whereNotNull('done_at')->with(['lead:id,reference,name', 'user:id,name'])
                        ->when($mine, fn ($q) => $q->where('user_id', $user->id))->latest('done_at')->limit(15)),
                ];
            }),

            new Tool('create_follow_up', 'Schedule a follow-up on a lead. The assignee gets it in their reminders.', [
                'lead' => Schema::ref('Lead id or reference'),
                'due_date' => Schema::string('YYYY-MM-DD, today or later'),
                'due_time' => Schema::string('HH:MM (24 h, default 10:00)'),
                'channel' => Schema::enum(array_keys(FollowUp::CHANNELS), 'How'),
                'note' => Schema::string('What to do', 255),
                'user_id' => Schema::int('Team member to do it (default: the lead\'s assignee, else me)'),
            ], ['lead', 'due_date', 'channel'], function (array $a, User $user) {
                $lead = self::find(Lead::class, $a['lead'], ['reference']);
                $before = self::maxId(FollowUp::class);
                $result = self::call($user, FollowUpController::class, 'store', collect($a)->only(['due_date', 'due_time', 'channel', 'note', 'user_id'])->all(), ['lead' => $lead]);

                return self::done($result, ['follow_up' => ($f = self::created(FollowUp::class, $before)) ? self::followUpRow($f) : null]);
            }, self::SALES),

            new Tool('complete_follow_up', 'Mark a follow-up done. An outcome is also saved as a note on the lead.', [
                'follow_up_id' => Schema::int('Follow-up id'),
                'outcome' => Schema::string('What happened', 255),
            ], ['follow_up_id'], function (array $a, User $user) {
                $f = self::find(FollowUp::class, $a['follow_up_id']);

                return self::done(self::call($user, FollowUpController::class, 'complete', ['outcome' => $a['outcome'] ?? null], ['followUp' => $f]));
            }, self::SALES),

            new Tool('snooze_follow_up', 'Move a follow-up 1, 2 or 7 days later.', [
                'follow_up_id' => Schema::int('Follow-up id'),
                'days' => Schema::enum(['1', '2', '7'], 'Days'),
            ], ['follow_up_id', 'days'], function (array $a, User $user) {
                $f = self::find(FollowUp::class, $a['follow_up_id']);

                return self::done(self::call($user, FollowUpController::class, 'snooze', ['days' => (int) $a['days']], ['followUp' => $f]), ['due_at' => $f->fresh()->due_at]);
            }, self::SALES),
        ];
    }

    /** @return list<Tool> */
    private static function customers(): array
    {
        return [
            Tool::read('list_customers', 'Customers (everyone who gave contact details), most recently active first, 30 per page.', [
                'q' => Schema::string('Search name, company, phone or email'),
                'source' => Schema::string('First traffic source (e.g. google, direct)'),
                'temperature' => Schema::enum(['hot', 'warm', 'cold'], 'Lead score band'),
                'state' => Schema::string('Indian state'),
                'account' => Schema::enum(['verified', 'subscribed'], 'Verified account, or newsletter subscribers'),
                'active_last_7_days' => Schema::bool('Only customers on the site in the last 7 days'),
                'sort' => Schema::enum(['recent', 'score', 'lead'], 'Order: last visit (default), score or last lead'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $order = match ($a['sort'] ?? null) {
                    'score' => ['score', null],
                    'lead' => ['last_lead_at', null],
                    default => ['last_visit_at', 'last_lead_at'],
                };
                $page = Customer::query()
                    ->withMax('visitors as last_visit_at', 'last_seen_at')
                    ->search($a['q'] ?? null)
                    ->when($a['source'] ?? null, fn ($q, $s) => $q->where('first_source', $s))
                    ->when(($a['temperature'] ?? null) === 'hot', fn ($q) => $q->where('score', '>=', LeadScore::hot()))
                    ->when(($a['temperature'] ?? null) === 'warm', fn ($q) => $q->whereBetween('score', [LeadScore::warm(), LeadScore::hot() - 1]))
                    ->when(($a['temperature'] ?? null) === 'cold', fn ($q) => $q->where('score', '<', LeadScore::warm()))
                    ->when($a['state'] ?? null, fn ($q, $s) => $q->where('state', $s))
                    ->when(($a['account'] ?? null) === 'verified', fn ($q) => $q->whereNotNull('verified_at'))
                    ->when(($a['account'] ?? null) === 'subscribed', fn ($q) => $q->whereNotNull('subscribed_at')->whereNull('unsubscribed_at'))
                    ->when($a['active_last_7_days'] ?? false, fn ($q) => $q->whereHas('visitors', fn ($v) => $v->where('last_seen_at', '>=', now()->subDays(7))))
                    ->orderByRaw('CASE WHEN '.$order[0].' IS NULL THEN 1 ELSE 0 END')->orderByDesc($order[0])
                    ->when($order[1], fn ($q, $o) => $q->orderByDesc($o))
                    ->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn (Customer $c) => self::customerRow($c));
            }),

            Tool::read('get_customer', 'One customer: details, score, all their leads and products asked about, website journey and interests, tracked links, tickets and messages the site sent them.', [
                'customer' => Schema::int('Customer id'),
            ], ['customer'], function (array $a) {
                $customer = self::find(Customer::class, $a['customer'], [], ['leads' => fn ($q) => $q->with('items')->latest()]);
                $visitorIds = $customer->visitors()->pluck('id')->all();

                return Present::model($customer, [
                    'temperature' => $customer->temperature(),
                    'location' => $customer->location(),
                    'admin_url' => route('admin.customers.show', $customer),
                    'leads' => $customer->leads->map(fn ($l) => self::leadRow($l)),
                    'products_asked_about' => $customer->leads->flatMap->items->groupBy('product_name')
                        ->map(fn ($items, $name) => ['name' => $name, 'product_id' => $items->first()->product_id, 'times' => $items->count(), 'qty' => $items->sum('quantity')])
                        ->sortByDesc('times')->values(),
                    'journey_stats' => Journey::stats($visitorIds),
                    'recent_visits' => Journey::visits($visitorIds, 10),
                    'interests' => Journey::interests($visitorIds),
                    'links' => $customer->links()->limit(10)->get()->map(fn ($l) => self::linkRow($l)),
                    'tickets' => $customer->tickets()->latest()->limit(10)->get()->map(fn ($t) => self::ticketRow($t)),
                    'messages_sent' => NotificationLog::where('related_type', Customer::class)->where('related_id', $customer->id)
                        ->orWhere(fn ($q) => $q->where('related_type', Lead::class)->whereIn('related_id', $customer->leads->pluck('id')))
                        ->latest()->limit(15)->get(['channel', 'recipient', 'subject', 'event', 'status', 'error', 'created_at']),
                ]);
            }),

            new Tool('send_customer_sign_in_link', 'Email the customer a 24-hour link to their account. For a customer with only a mobile number the link is returned for the team to send on WhatsApp (to their own number only).', [
                'customer' => Schema::int('Customer id'),
            ], ['customer'], function (array $a, User $user) {
                $customer = self::find(Customer::class, $a['customer']);
                $result = self::call($user, CustomerController::class, 'sendLink', [], ['customer' => $customer]);

                return self::done($result, ['sign_in_link' => $result['sign_in_link'] ?? null]);
            }, self::SALES, notifies: true),
        ];
    }

    /** @return list<Tool> */
    private static function quotations(): array
    {
        $line = Schema::object([
            'product_id' => Schema::int('Product id (optional)'),
            'description' => Schema::string('Item text (default: the product name)', 255),
            'pack' => Schema::string('Size / pack, e.g. 600 × 1200 mm', 60),
            'hsn' => Schema::string('HSN code', 20),
            'quantity' => Schema::number('Quantity (default 1)'),
            'unit' => Schema::string('Unit, e.g. box, sq m, nos', 20),
            'unit_price' => Schema::number('Price per unit in INR, before GST'),
            'gst_percent' => Schema::number('GST % (0–28; default from Settings → Quotations)'),
        ]);
        $fields = [
            'customer_name' => Schema::string('Customer name', 150),
            'customer_company' => Schema::string('Company', 150),
            'customer_phone' => Schema::string('Phone', 30),
            'customer_email' => Schema::string('Email', 190),
            'customer_gst' => Schema::string('GSTIN (15 characters)', 20),
            'customer_address' => Schema::string('Address', 500),
            'valid_until' => Schema::string('Valid until YYYY-MM-DD'),
            'discount' => Schema::number('Discount in INR'),
            'shipping' => Schema::number('Freight in INR'),
            'terms' => Schema::string('Terms & conditions', 3000),
            'notes' => Schema::string('Notes for the customer', 2000),
        ];
        $keys = array_keys($fields);

        return [
            Tool::read('list_quotations', 'Quotations newest first, 30 per page, with totals by status.', [
                'status' => Schema::enum(array_keys(Quotation::STATUSES), 'Status'),
                'q' => Schema::string('Search number, customer or company'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = Quotation::query()->with(['lead:id,reference', 'creator:id,name'])
                    ->when($a['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                    ->when($a['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('number', 'like', "%{$t}%")->orWhere('customer_name', 'like', "%{$t}%")->orWhere('customer_company', 'like', "%{$t}%")))
                    ->latest()->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($q) => self::quotationRow($q)) + [
                    'totals_by_status' => Quotation::selectRaw('status, count(*) as n, sum(total) as value')->groupBy('status')->get()->keyBy('status')->map->only(['n', 'value']),
                ];
            }),

            Tool::read('get_quotation', 'One quotation with its lines, totals, tax breakdown, the customer\'s link and PDF address, and the last tracked link used to send it.', [
                'quotation' => Schema::ref('Quotation id or number'),
            ], ['quotation'], fn (array $a) => self::quotationDetail(self::find(Quotation::class, $a['quotation'], ['number']))),

            new Tool('create_quotation', 'Create a draft quotation. With a lead, the customer details, its products and the default validity, terms and GST are filled in as the panel does; anything you send overrides them. Prices are INR.', [
                'lead' => Schema::ref('Lead id or reference to quote for (optional)'),
                ...$fields,
                'lines' => Schema::list($line, 'Items (required unless the lead has products)', 60),
            ], [], function (array $a, User $user) use ($keys) {
                $settings = app(Settings::class);
                $gst = (float) $settings->get('quote_default_gst', 18);
                $lead = isset($a['lead']) ? self::find(Lead::class, $a['lead'], ['reference'], ['items']) : null;
                $input = self::merge([
                    'lead_id' => $lead?->id,
                    'customer_name' => $lead?->name,
                    'customer_company' => $lead?->company,
                    'customer_phone' => $lead?->phone,
                    'customer_email' => $lead?->email,
                    'customer_gst' => $lead?->gst_number,
                    'customer_address' => $lead ? collect([$lead->city, $lead->state, $lead->pincode])->filter()->implode(', ') : null,
                    'valid_until' => now()->addDays((int) $settings->get('quote_validity_days', 15))->toDateString(),
                    'terms' => $settings->get('quote_terms'),
                    'lines' => $lead ? $lead->items->map(fn ($i) => ['product_id' => $i->product_id, 'description' => $i->product_name, 'pack' => $i->pack, 'quantity' => $i->quantity, 'unit' => 'nos'])->all() : [],
                ], $a, [...$keys, 'lines']);
                $input['lines'] = array_map(fn ($l) => $l + ['gst_percent' => $gst], (array) $input['lines']);
                if (! $input['lines']) {
                    throw new ToolError('Add at least one line.');
                }
                $before = self::maxId(Quotation::class);
                $result = self::call($user, QuotationController::class, 'store', $input);

                return self::done($result, ['quotation' => self::quotationDetail(self::created(Quotation::class, $before))]);
            }, self::SALES),

            new Tool('update_quotation', 'Edit a quotation that the customer has not accepted or declined yet. Only the fields you send change; lines, when sent, replace all lines. The customer sees the new version at the same link.', [
                'quotation' => Schema::ref('Quotation id or number'),
                ...$fields,
                'lines' => Schema::list($line, 'All lines (replaces the current ones)', 60),
            ], ['quotation'], function (array $a, User $user) use ($keys) {
                $quotation = self::find(Quotation::class, $a['quotation'], ['number'], ['items']);
                $current = collect($quotation->only($keys))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();
                $current['lines'] = $quotation->items->map->only(['product_id', 'description', 'pack', 'hsn', 'quantity', 'unit', 'unit_price', 'gst_percent'])->all();
                $input = self::merge($current, $a, [...$keys, 'lines']);

                return self::done(self::call($user, QuotationController::class, 'update', $input, ['quotation' => $quotation]), ['quotation' => self::quotationDetail($quotation->fresh())]);
            }, self::SALES),

            new Tool('duplicate_quotation', 'Copy a quotation to a new draft with a new number and validity.', [
                'quotation' => Schema::ref('Quotation id or number'),
            ], ['quotation'], function (array $a, User $user) {
                $quotation = self::find(Quotation::class, $a['quotation'], ['number']);
                $before = self::maxId(Quotation::class);
                $result = self::call($user, QuotationController::class, 'duplicate', [], ['quotation' => $quotation]);

                return self::done($result, ['quotation' => self::quotationRow(self::created(Quotation::class, $before))]);
            }, self::SALES),

            new Tool('send_quotation', 'Make a tracked link to the customer\'s quotation page for a channel, mark the quotation sent and the lead quoted. Returns the link, the message text and share links (WhatsApp, SMS, email) for the team to send. Confirm with the user first.', [
                'quotation' => Schema::ref('Quotation id or number'),
                'channel' => Schema::enum(array_keys(TrackedLink::CHANNELS), 'How it will be sent'),
            ], ['quotation', 'channel'], function (array $a, User $user) {
                $quotation = self::find(Quotation::class, $a['quotation'], ['number']);
                $before = self::maxId(TrackedLink::class);
                $result = self::call($user, QuotationController::class, 'send', ['channel' => $a['channel']], ['quotation' => $quotation]);
                $link = self::created(TrackedLink::class, $before);

                return self::done($result, ['link' => $link ? self::linkDetail($link) : null]);
            }, self::SALES, notifies: true),

            new Tool('delete_quotation', 'Delete a draft quotation (sent ones cannot be deleted). Confirm with the user first.', [
                'quotation' => Schema::ref('Quotation id or number'),
            ], ['quotation'], function (array $a, User $user) {
                $quotation = self::find(Quotation::class, $a['quotation'], ['number']);

                return self::done(self::call($user, QuotationController::class, 'destroy', [], ['quotation' => $quotation]) + ['message' => 'Draft deleted.']);
            }, self::SALES, destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function tickets(): array
    {
        return [
            Tool::read('list_tickets', 'Support tickets from customer accounts, latest reply first, 25 per page.', [
                'status' => Schema::enum([...array_keys(Ticket::STATUSES), 'all'], 'Status (default open)'),
                'q' => Schema::string('Search reference or subject'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $status = $a['status'] ?? 'open';
                $page = Ticket::with(['customer:id,name,company', 'assignee:id,name'])->withCount('messages')
                    ->when(array_key_exists($status, Ticket::STATUSES), fn ($q) => $q->where('status', $status))
                    ->when($a['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$t}%")->orWhere('subject', 'like', "%{$t}%")))
                    ->orderByDesc('last_reply_at')->orderByDesc('id')
                    ->paginate(25, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($t) => self::ticketRow($t)) + [
                    'counts_by_status' => Ticket::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
                ];
            }),

            Tool::read('get_ticket', 'One support ticket with the whole conversation.', [
                'ticket' => Schema::ref('Ticket id or reference'),
            ], ['ticket'], function (array $a) {
                $ticket = self::find(Ticket::class, $a['ticket'], ['reference'], ['customer', 'messages.user:id,name', 'assignee:id,name']);

                return self::ticketRow($ticket) + [
                    'customer' => $ticket->customer ? self::customerRow($ticket->customer) : null,
                    'messages' => $ticket->messages->map(fn ($m) => ['from' => $m->author, 'by' => $m->user?->name, 'body' => $m->body, 'at' => Present::plain($m->created_at)])->all(),
                ];
            }),

            new Tool('reply_to_ticket', 'Reply on a support ticket: saved in the customer\'s account and emailed (and sent on WhatsApp when set up). Marks it answered, or closed with close=true. Confirm the wording with the user first.', [
                'ticket' => Schema::ref('Ticket id or reference'),
                'body' => Schema::string('Reply text (plain text)', 5000),
                'close' => Schema::bool('Close the ticket with this reply'),
            ], ['ticket', 'body'], function (array $a, User $user) {
                $ticket = self::find(Ticket::class, $a['ticket'], ['reference']);

                return self::done(self::call($user, TicketController::class, 'reply', ['body' => $a['body'], 'close' => (bool) ($a['close'] ?? false)], ['ticket' => $ticket]));
            }, self::SALES, notifies: true),

            new Tool('update_ticket', 'Change a ticket\'s status or assignee. A status change notifies the customer.', [
                'ticket' => Schema::ref('Ticket id or reference'),
                'status' => Schema::enum(array_keys(Ticket::STATUSES), 'Status'),
                'assigned_to' => Schema::int('Team member id; 0 = nobody'),
            ], ['ticket'], function (array $a, User $user) {
                $ticket = self::find(Ticket::class, $a['ticket'], ['reference']);
                $input = self::merge(['status' => $ticket->status, 'assigned_to' => $ticket->assigned_to], $a, ['status', 'assigned_to']);
                $input['assigned_to'] = $input['assigned_to'] ?: null;

                return self::done(self::call($user, TicketController::class, 'update', $input, ['ticket' => $ticket]), ['ticket' => self::ticketRow($ticket->fresh())]);
            }, self::SALES, notifies: true),
        ];
    }

    /** @return list<Tool> */
    private static function links(): array
    {
        return [
            Tool::read('list_tracked_links', 'Tracked links sent to customers (personal) or used in campaigns, newest first, with opens.', [
                'channel' => Schema::enum(array_keys(TrackedLink::CHANNELS), 'Channel'),
                'status' => Schema::enum(['opened', 'unopened'], 'Opened or not'),
                'type' => Schema::enum(['personal', 'campaign'], 'For one customer, or a campaign link'),
                'mine' => Schema::bool('Only links I made'),
                'page' => Schema::page(),
            ], [], function (array $a, User $user) {
                $page = TrackedLink::query()->with(['customer:id,name,company', 'creator:id,name', 'product:id,name,slug'])
                    ->when($a['channel'] ?? null, fn ($q, $c) => $q->where('channel', $c))
                    ->when(($a['status'] ?? null) === 'opened', fn ($q) => $q->where('opens_count', '>', 0))
                    ->when(($a['status'] ?? null) === 'unopened', fn ($q) => $q->where('opens_count', 0))
                    ->when(($a['type'] ?? null) === 'personal', fn ($q) => $q->whereNotNull('customer_id'))
                    ->when(($a['type'] ?? null) === 'campaign', fn ($q) => $q->whereNull('customer_id'))
                    ->when($a['mine'] ?? false, fn ($q) => $q->where('created_by', $user->id))
                    ->latest()->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($l) => self::linkRow($l));
            }),

            Tool::read('get_tracked_link', 'One tracked link: address, message text, share links and every open (device, new device or not).', [
                'link' => Schema::int('Link id'),
            ], ['link'], fn (array $a) => self::linkDetail(self::find(TrackedLink::class, $a['link']))),

            Tool::read('list_link_targets', 'Where a tracked link can point: key pages, collections and products, as target values for create_tracked_link.', [], [], fn () => ['targets' => LinkController::targets()]),

            new Tool('create_tracked_link', 'Make a short tracked link to a product, collection or page, optionally for one customer or lead. Opening it ties the visit to the customer and alerts the creator. Returns the link, the message and share links.', [
                'target' => Schema::string('Destination: product:{id}, category:{id} or page:/path (see list_link_targets)'),
                'channel' => Schema::enum(array_keys(TrackedLink::CHANNELS), 'How it will be sent'),
                'customer_id' => Schema::int('Customer it is for'),
                'lead_id' => Schema::int('Lead it is for (customer taken from the lead)'),
                'label' => Schema::string('Label (default: the destination name)', 190),
                'note' => Schema::string('Internal note', 190),
                'expires_days' => Schema::int('Expire after N days (0 = never; default from settings)', 0, 3650),
            ], ['target', 'channel'], function (array $a, User $user) {
                $before = self::maxId(TrackedLink::class);
                $result = self::call($user, LinkController::class, 'store', collect($a)->only(['target', 'channel', 'customer_id', 'lead_id', 'label', 'note', 'expires_days'])->all());

                return self::done($result, ['link' => ($l = self::created(TrackedLink::class, $before)) ? self::linkDetail($l) : null]);
            }, self::SALES),

            new Tool('expire_tracked_link', 'Switch a tracked link off: it then only shows the page, without tying the visit to the customer.', [
                'link' => Schema::int('Link id'),
            ], ['link'], function (array $a, User $user) {
                return self::done(self::call($user, LinkController::class, 'expire', [], ['link' => self::find(TrackedLink::class, $a['link'])]));
            }, self::SALES),
        ];
    }

    /** @return list<Tool> */
    private static function visitors(): array
    {
        return [
            Tool::read('list_visitors', 'Website visitors, most recent first, with their most viewed product, 40 per page.', [
                'who' => Schema::enum(['known', 'anonymous', 'returning'], 'Known (customer), anonymous or returning visitors'),
                'source' => Schema::string('First traffic source'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = Visitor::query()->with('customer:id,name,company')
                    ->when(($a['who'] ?? null) === 'known', fn ($q) => $q->whereNotNull('customer_id'))
                    ->when(($a['who'] ?? null) === 'anonymous', fn ($q) => $q->whereNull('customer_id'))
                    ->when(($a['who'] ?? null) === 'returning', fn ($q) => $q->where('visits_count', '>', 1))
                    ->when($a['source'] ?? null, fn ($q, $s) => $q->where('first_source', $s))
                    ->where('pageviews_count', '>', 0)->orderByDesc('last_seen_at')
                    ->paginate(40, ['*'], 'page', (int) ($a['page'] ?? 1));
                $top = Event::whereIn('visitor_id', collect($page->items())->pluck('id'))->where('type', 'product_view')
                    ->selectRaw('visitor_id, product_id, count(*) as views')->groupBy('visitor_id', 'product_id')->with('product:id,name')->get()
                    ->groupBy('visitor_id')->map(fn ($rows) => $rows->sortByDesc('views')->first());

                return Present::page($page, fn (Visitor $v) => Present::model($v, ['label' => $v->label(), 'customer' => $v->customer, 'top_product' => $top[$v->id]?->product ?? null], ['token', 'user_agent'])) + [
                    'online_now' => Visitor::where('last_seen_at', '>=', now()->subMinutes(5))->count(),
                ];
            }),

            Tool::read('get_visitor', 'One visitor\'s journey: stats, visits with pages and events, and interests. Visitors who became customers are shown as the customer.', [
                'visitor' => Schema::int('Visitor id'),
            ], ['visitor'], function (array $a) {
                $visitor = self::find(Visitor::class, $a['visitor']);
                $ids = [$visitor->id];

                return Present::model($visitor, [
                    'label' => $visitor->label(),
                    'customer' => $visitor->customer_id ? self::customerRow($visitor->customer) : null,
                    'stats' => Journey::stats($ids),
                    'visits' => Journey::visits($ids),
                    'interests' => Journey::interests($ids),
                ], ['token', 'user_agent']);
            }),

            Tool::read('list_messages_sent', 'Every email and WhatsApp message the site sent, with success or the error, newest first, 50 per page.', [
                'channel' => Schema::enum(['email', 'whatsapp'], 'Channel'),
                'failed' => Schema::bool('Only failed ones'),
                'q' => Schema::string('Search recipient or subject'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = NotificationLog::query()
                    ->when($a['channel'] ?? null, fn ($q, $c) => $q->where('channel', $c))
                    ->when($a['failed'] ?? false, fn ($q) => $q->where('status', 'failed'))
                    ->when($a['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('recipient', 'like', "%{$t}%")->orWhere('subject', 'like', "%{$t}%")))
                    ->latest('id')->paginate(50, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($n) => Present::model($n));
            }),
        ];
    }

    public static function leadRow(Lead $lead): array
    {
        return Present::plain([
            'id' => $lead->id,
            'reference' => $lead->reference,
            'type' => $lead->type,
            'status' => $lead->status,
            'name' => $lead->name,
            'company' => $lead->company,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'city' => $lead->city,
            'state' => $lead->state,
            'products' => $lead->relationLoaded('items') ? $lead->items->pluck('product_name')->all() : null,
            'assigned_to' => $lead->relationLoaded('assignee') ? $lead->assignee?->name : $lead->assigned_to,
            'customer_id' => $lead->customer_id,
            'spam_reason' => $lead->status === 'spam' ? $lead->spam_reason : null,
            'created_at' => $lead->created_at,
        ]);
    }

    public static function customerRow(Customer $c): array
    {
        return Present::plain([
            'id' => $c->id, 'name' => $c->name, 'company' => $c->company, 'phone' => $c->phone, 'email' => $c->email,
            'city' => $c->city, 'state' => $c->state, 'score' => $c->score, 'temperature' => $c->temperature(),
            'leads_count' => $c->leads_count, 'first_source' => $c->first_source, 'last_lead_at' => $c->last_lead_at,
            'last_visit_at' => $c->last_visit_at ?? $c->last_seen_at, 'verified' => (bool) $c->verified_at,
            'subscribed' => $c->subscribed_at && ! $c->unsubscribed_at,
        ]);
    }

    public static function followUpRow(FollowUp $f): array
    {
        return Present::plain([
            'id' => $f->id, 'due_at' => $f->due_at, 'channel' => $f->channel, 'note' => $f->note, 'overdue' => $f->isOverdue(),
            'done_at' => $f->done_at, 'outcome' => $f->outcome,
            'lead' => $f->relationLoaded('lead') ? $f->lead : $f->lead_id,
            'customer' => $f->relationLoaded('customer') ? $f->customer : $f->customer_id,
            'assigned_to' => $f->relationLoaded('user') ? $f->user?->name : $f->user_id,
        ]);
    }

    public static function quotationRow(?Quotation $q): ?array
    {
        return $q ? Present::plain([
            'id' => $q->id, 'number' => $q->number, 'status' => $q->status, 'customer_name' => $q->customer_name,
            'customer_company' => $q->customer_company, 'total' => $q->total, 'valid_until' => $q->valid_until,
            'lead' => $q->relationLoaded('lead') ? $q->lead?->reference : $q->lead_id, 'sent_at' => $q->sent_at,
            'viewed_at' => $q->viewed_at, 'responded_at' => $q->responded_at, 'created_at' => $q->created_at,
        ]) : null;
    }

    private static function quotationDetail(?Quotation $q): ?array
    {
        if (! $q) {
            return null;
        }
        $q->load(['items', 'lead:id,reference', 'creator:id,name']);
        $link = TrackedLink::where('target_path', '/quote/'.$q->token)->latest()->first();

        return Present::model($q, [
            'status_label' => $q->statusLabel(),
            'public_url' => $q->publicUrl(),
            'pdf_url' => route('quote.pdf', $q->token),
            'admin_url' => route('admin.quotations.show', $q),
            'items' => $q->items->map->only(['product_id', 'description', 'pack', 'hsn', 'quantity', 'unit', 'unit_price', 'gst_percent', 'amount']),
            'tax_breakdown' => $q->taxBreakdown(),
            'last_link' => $link ? self::linkRow($link) : null,
        ], ['token']);
    }

    public static function ticketRow(Ticket $t): array
    {
        return Present::plain([
            'id' => $t->id, 'reference' => $t->reference, 'subject' => $t->subject, 'category' => $t->category, 'status' => $t->status,
            'customer' => $t->relationLoaded('customer') ? $t->customer : $t->customer_id,
            'assigned_to' => $t->relationLoaded('assignee') ? $t->assignee?->name : $t->assigned_to,
            'messages' => $t->messages_count ?? null, 'last_reply_at' => $t->last_reply_at, 'created_at' => $t->created_at,
        ]);
    }

    public static function linkRow(TrackedLink $l): array
    {
        return Present::plain([
            'id' => $l->id, 'url' => $l->url(), 'label' => $l->label, 'target_path' => $l->target_path, 'channel' => $l->channel,
            'customer' => $l->relationLoaded('customer') ? $l->customer : $l->customer_id, 'lead_id' => $l->lead_id,
            'opens' => $l->opens_count, 'expired' => $l->isExpired(), 'expires_at' => $l->expires_at, 'created_at' => $l->created_at,
        ]);
    }

    private static function linkDetail(TrackedLink $l): array
    {
        $l->load(['customer', 'lead:id,reference', 'product:id,name', 'creator:id,name', 'opens']);
        $message = $l->message((string) app(Settings::class)->get('link_message'));

        return self::linkRow($l) + [
            'note' => $l->note,
            'created_by' => $l->creator?->name,
            'message' => $message,
            'share_urls' => $l->shareUrls($message),
            'open_log' => $l->opens->map(fn ($o) => Present::model($o, [], ['visitor_id']))->all(),
        ];
    }
}
