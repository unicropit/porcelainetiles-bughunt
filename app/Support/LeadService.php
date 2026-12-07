<?php

namespace App\Support;

use App\Mail\LeadReceived;
use App\Mail\NewLeadAlert;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Every public form ends up here: one leads table, customers matched by
 * phone or email so repeat enquiries join the same customer.
 */
class LeadService
{
    public function __construct(private Settings $settings) {}

    /**
     * @param  array<string, mixed>  $data  validated form fields
     * @param  list<array{product_id: ?int, product_name: string, pack: ?string, quantity: int, notes: ?string}>  $items
     */
    public function capture(string $type, array $data, array $items, Request $request, bool $trusted = false): Lead
    {
        // $trusted: a one-click enquiry from a customer this browser already belongs to (no form to guard).
        if (! $trusted) {
            SpamGuard::verifyHuman($request);
        }
        $spamReason = $trusted ? null : SpamGuard::reason($request);
        $spam = $spamReason !== null;
        $data = $this->clean($data);
        // Campaign attribution (requirements 7.3): the campaign this visitor is seeing right now.
        $data['campaign_id'] ??= rescue(fn () => CampaignResolver::current($request)?->id, null, report: false);

        $created = false;
        $lead = DB::transaction(function () use ($type, $data, $items, $request, $spam, $spamReason, &$created) {
            $customer = null;
            if (! $spam) {
                [$customer, $created] = $this->findOrCreateCustomer($type, $data);
            }

            $lead = Lead::create([
                ...$data,
                'reference' => 'TMP-'.Str::random(12),
                'type' => $type,
                'status' => $spam ? 'spam' : 'new',
                'spam_reason' => $spamReason,
                'customer_id' => $customer?->id,
                'page_url' => Str::limit((string) ($request->input('page_url') ?: $request->headers->get('referer')), 490, ''),
                'referrer' => Str::limit((string) $request->session()->get('first_referrer'), 490, ''),
                'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
                'ip_hash' => SpamGuard::ipHash($request),
            ]);

            $lead->update(['reference' => 'UB'.now()->format('y').str_pad((string) $lead->id, 5, '0', STR_PAD_LEFT)]);

            foreach ($items as $item) {
                $lead->items()->create($item);
            }

            if ($customer) {
                $customer->increment('leads_count', 1, ['last_lead_at' => now()]);
            }

            return $lead;
        });

        if (! $spam && $lead->campaign_id) {
            rescue(fn () => \App\Models\Campaign::whereKey($lead->campaign_id)->increment('leads'), report: false);
        }

        if (! $spam) {
            // Single-entry sign-in (requirements 8.1): the person is now known on this browser.
            // A contact created just now from this browser is verified here; a returning contact
            // typed on a new browser is identified for tracking only until they confirm by code.
            if ($lead->customer) {
                CustomerSession::identify($request, $lead->customer, verified: $created);
            }
            // Everything this browser did before (and does after) now belongs to the customer.
            app(Tracker::class)->attachLead($request, $lead);
            $this->notify($lead);
            rescue(fn () => TagManager::serverLead($lead, $request), report: false);
            $this->watchForSpikes();
        }

        return $lead;
    }

    public function matchCustomer(string $type, array $data): Customer
    {
        return $this->findOrCreateCustomer($type, $data)[0];
    }

    /**
     * One customer per person, matched by mobile number or email (requirements 8.3).
     *
     * @return array{0: Customer, 1: bool} the customer and whether it was created now
     */
    public function findOrCreateCustomer(string $type, array $data): array
    {
        $phoneKey = Customer::phoneKey($data['phone'] ?? null);
        $email = $data['email'] ?? null;

        $customer = ($phoneKey ? Customer::where('phone_key', $phoneKey)->first() : null)
            ?? ($email ? Customer::where('email', $email)->first() : null);

        $fields = collect($data)->only(['name', 'company', 'phone', 'email', 'gst_number', 'city', 'state', 'pincode', 'country_code'])->filter()->all();

        if (! $customer) {
            return [Customer::create([...$fields, 'phone_key' => $phoneKey, 'first_source' => $type, 'subscribed_at' => $type === 'newsletter' ? now() : null]), true];
        }

        // Keep what we know; fill gaps and refresh details the person just gave us.
        if ($type === 'newsletter') {
            $fields = array_diff_key($fields, ['name' => 1]);
            $customer->subscribed_at ??= now();
            $customer->unsubscribed_at = null;
        }
        $customer->fill($fields);
        if ($phoneKey) {
            $customer->phone_key = $phoneKey;
        }
        $customer->save();

        return [$customer, false];
    }

    /** Alert the team when forms are flooded (bots, fake-lead attacks — requirements 19.6). */
    private function watchForSpikes(): void
    {
        $limit = (int) $this->settings->get('form_spike_threshold', 40);
        if ($limit > 0 && Lead::where('created_at', '>=', now()->subHour())->count() === $limit) {
            AuditLog::record('forms.spike', "{$limit} form submissions in the last hour. Check Leads → Spam and consider switching on the Turnstile check.");
        }
    }

    private function clean(array $data): array
    {
        $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);

        if (! empty($data['email'])) {
            $data['email'] = Str::lower($data['email']);
        }
        if (! empty($data['gst_number'])) {
            $data['gst_number'] = Str::upper($data['gst_number']);
        }

        return collect($data)->only([
            'name', 'company', 'business_type', 'phone', 'email', 'gst_number', 'city', 'state', 'pincode', 'country_code', 'message', 'preferred_time', 'campaign_id', 'details',
        ])->all();
    }

    public function notify(Lead $lead): void
    {
        $lead->loadMissing('items');

        $recipients = collect(explode(',', (string) $this->settings->get('lead_notify_emails', $this->settings->get('email_sales'))))
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique();

        try {
            if ($recipients->isNotEmpty() && $lead->type !== 'newsletter') {
                Mail::to($recipients->all())->send(new NewLeadAlert($lead));
            }
            if ($lead->email && $lead->type !== 'newsletter' && $this->settings->get('send_customer_confirmation')) {
                Mail::to($lead->email)->send(new LeadReceived($lead));
            }
        } catch (Throwable $e) {
            // A mail problem must never lose the enquiry.
            Log::warning('Lead notification failed', ['lead' => $lead->reference, 'error' => $e->getMessage()]);
        }
    }
}
