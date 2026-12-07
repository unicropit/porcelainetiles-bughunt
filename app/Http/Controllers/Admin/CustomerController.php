<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Journey;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withMax('visitors as last_visit_at', 'last_seen_at')
            ->search($request->query('q'))
            ->when($request->filled('source'), fn ($q) => $q->where('first_source', $request->query('source')))
            ->when($request->query('temp') === 'hot', fn ($q) => $q->where('score', '>=', \App\Support\LeadScore::hot()))
            ->when($request->query('temp') === 'warm', fn ($q) => $q->whereBetween('score', [\App\Support\LeadScore::warm(), \App\Support\LeadScore::hot() - 1]))
            ->when($request->query('temp') === 'cold', fn ($q) => $q->where('score', '<', \App\Support\LeadScore::warm()))
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->query('state')))
            ->when($request->query('account') === 'verified', fn ($q) => $q->whereNotNull('verified_at'))
            ->when($request->query('account') === 'subscribed', fn ($q) => $q->whereNotNull('subscribed_at')->whereNull('unsubscribed_at'))
            ->when($request->query('active') === '7', fn ($q) => $q->whereHas('visitors', fn ($v) => $v->where('last_seen_at', '>=', now()->subDays(7))))
            // Default: whoever was on the site most recently first (requirements 16).
            ->when(match ($request->query('sort')) {
                'score' => ['score', null],
                'lead' => ['last_lead_at', null],
                default => ['last_visit_at', 'last_lead_at'],
            }, fn ($q, $order) => $q->orderByRaw('CASE WHEN '.$order[0].' IS NULL THEN 1 ELSE 0 END')->orderByDesc($order[0])->when($order[1], fn ($q2) => $q2->orderByDesc($order[1])))
            ->paginate(30)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'states' => Customer::whereNotNull('state')->distinct()->orderBy('state')->pluck('state'),
        ]);
    }

    public function show(Customer $customer)
    {
        $customer->load(['leads' => fn ($q) => $q->with('items')->latest()]);

        // Products this customer asked about, most requested first.
        $interests = $customer->leads->flatMap->items
            ->groupBy('product_name')
            ->map(fn ($items, $name) => ['name' => $name, 'product_id' => $items->first()->product_id, 'times' => $items->count(), 'qty' => $items->sum('quantity')])
            ->sortByDesc('times')
            ->values();

        $visitorIds = $customer->visitors()->pluck('id')->all();

        return view('admin.customers.show', [
            'customer' => $customer,
            'interests' => $interests,
            'engagement' => Journey::interests($visitorIds),
            'stats' => Journey::stats($visitorIds),
            'visits' => Journey::visits($visitorIds),
            'links' => $customer->links()->limit(10)->get(),
            'linkTargets' => LinkController::targets(),
            'tickets' => $customer->tickets()->latest()->limit(10)->get(),
            'notifications' => \App\Models\NotificationLog::where('related_type', Customer::class)->where('related_id', $customer->id)
                ->orWhere(fn ($q) => $q->where('related_type', \App\Models\Lead::class)->whereIn('related_id', $customer->leads->pluck('id')))
                ->latest()->limit(15)->get(),
            'activity' => Journey::daily($visitorIds, 30),
        ]);
    }

    /** Emails the customer a one-day sign-in link to their dashboard. */
    public function sendLink(Customer $customer)
    {
        // Mobile-only customer: show the link so the team can send it on WhatsApp.
        if (! $customer->email) {
            \App\Support\AuditLog::record('customer.link_created', "Sign-in link created for customer #{$customer->id} (to send on WhatsApp).");

            return back()->with('status', 'Sign-in link created (valid 24 hours). Send it to the customer on WhatsApp — only to their own number.')
                ->with('sign_in_link', \App\Http\Controllers\Site\AccountController::magicUrl($customer));
        }
        $sent = \App\Support\Notifier::email($customer->email, new \App\Mail\CustomerNotice(
            'Your account link',
            'Open your account',
            ['Use the button below to see your inquiries, quotations and support tickets. The link works for 24 hours.'],
            'Open my account',
            \App\Http\Controllers\Site\AccountController::magicUrl($customer),
        ), 'account.sign_in_link', $customer);
        \App\Support\AuditLog::record('customer.link_sent', "Sign-in link emailed to customer #{$customer->id}.");

        return back()->with($sent ? 'status' : 'error', $sent ? 'Sign-in link sent to '.$customer->email.'.' : 'The email could not be sent (check Settings → Email).');
    }
}
