<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Support\Journey;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = $this->filtered($request)
            ->with(['items:id,lead_id,product_name', 'assignee:id,name'])
            ->withCount('items')
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $counts = Lead::where('status', '!=', 'spam')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.leads.index', [
            'leads' => $leads,
            'counts' => $counts,
            'spamCount' => Lead::where('status', 'spam')->count(),
        ]);
    }

    /**
     * Kanban view of open leads by status.
     */
    public function board(Request $request)
    {
        $leads = Lead::where('status', '!=', 'spam')
            ->where(fn ($q) => $q->whereIn('status', ['new', 'contacted', 'quoted'])->orWhere('updated_at', '>=', now()->subDays(30)))
            ->when($request->query('mine'), fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->with(['items:id,lead_id,product_name', 'customer:id,score', 'assignee:id,name', 'followUps' => fn ($q) => $q->whereNull('done_at')])
            ->latest()
            ->limit(400)
            ->get()
            ->groupBy('status');

        $columns = collect(['new', 'contacted', 'quoted', 'won', 'lost'])->mapWithKeys(fn ($s) => [$s => $leads->get($s, collect())]);

        return view('admin.leads.board', ['columns' => $columns]);
    }

    public function show(Lead $lead)
    {
        $lead->load(['items.product', 'notes.user', 'messages.user', 'customer', 'assignee', 'followUps.user', 'quotations']);

        $otherLeads = $lead->customer
            ? $lead->customer->leads()->whereKeyNot($lead->id)->withCount('items')->limit(10)->get()
            : collect();

        $visitorIds = $lead->visitor_id ? [$lead->visitor_id] : [];

        return view('admin.leads.show', [
            'lead' => $lead,
            'journey' => Journey::visits($visitorIds, 5, $lead->created_at),
            'journeyStats' => Journey::stats($visitorIds),
            'engagement' => Journey::interests($visitorIds, 5),
            'links' => $lead->customer ? $lead->customer->links()->limit(5)->get() : collect(),
            'linkTargets' => LinkController::targets(),
            'scoreRules' => \App\Support\LeadScore::rules(),
            'otherLeads' => $otherLeads,
            'team' => User::where('is_active', true)->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SALES])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')],
            'lost_reason' => 'nullable|string|max:255',
        ]);
        $data['lost_reason'] = $data['status'] === 'lost' ? ($data['lost_reason'] ?? $lead->lost_reason) : null;

        if ($data['status'] !== 'new' && ! $lead->contacted_at) {
            $data['contacted_at'] = now();
        }

        $lead->update($data);

        return back()->with('status', "Lead {$lead->reference} updated.");
    }

    public function note(Request $request, Lead $lead)
    {
        $data = $request->validate(['body' => 'required|string|max:5000']);

        $lead->notes()->create(['body' => $data['body'], 'user_id' => $request->user()->id]);

        return back()->with('status', 'Note added.');
    }

    /** Reply to the customer on this inquiry: shown in their dashboard, emailed and (optionally) sent on WhatsApp. */
    public function reply(Request $request, Lead $lead)
    {
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $lead->messages()->create(['user_id' => $request->user()->id, 'customer_id' => $lead->customer_id, 'author' => 'staff', 'body' => trim(strip_tags($data['body']))]);
        if ($lead->status === 'new') {
            $lead->update(['status' => 'contacted']);
        }
        $lead->touch();

        if ($customer = $lead->customer) {
            $link = \App\Http\Controllers\Site\AccountController::magicUrl($customer);
            $email = $customer->email ?: $lead->email;
            $sent = \App\Support\Notifier::email($email, new \App\Mail\CustomerNotice(
                "Reply on your inquiry {$lead->reference}",
                'Our team replied to your inquiry',
                [\Illuminate\Support\Str::limit($data['body'], 1500)],
                'Read and reply',
                $link,
            ), 'inquiry.staff_reply', $lead);
            $wa = \App\Support\Notifier::whatsapp($customer->phone ?: $lead->phone, (string) app(\App\Support\Settings::class)->get('wa_tpl_reply'), [$customer->displayName(), $lead->reference, $link], 'inquiry.staff_reply', $lead);
        }

        $how = array_filter([($sent ?? false) ? 'email' : null, ($wa ?? false) ? 'WhatsApp' : null]);

        return back()->with('status', 'Reply saved in the customer\'s dashboard'.($how ? ' and sent by '.implode(' and ', $how) : '').'.');
    }

    public function destroy(Lead $lead)
    {
        $customer = $lead->customer;
        $lead->delete();
        $customer?->update(['leads_count' => $customer->leads()->count()]);

        return redirect()->route('admin.leads.index')->with('status', "Lead {$lead->reference} deleted.");
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('items')->latest();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel-friendly UTF-8
            fputcsv($out, ['Reference', 'Date', 'Type', 'Status', 'Name', 'Company', 'Phone', 'Email', 'GSTIN', 'City', 'State', 'Pincode', 'Products', 'Message']);

            $query->chunk(500, function ($leads) use ($out) {
                foreach ($leads as $lead) {
                    fputcsv($out, array_map([self::class, 'csvSafe'], [
                        $lead->reference,
                        $lead->created_at->format('Y-m-d H:i'),
                        $lead->typeLabel(),
                        $lead->statusLabel(),
                        $lead->name,
                        $lead->company,
                        $lead->phone,
                        $lead->email,
                        $lead->gst_number,
                        $lead->city,
                        $lead->state,
                        $lead->pincode,
                        $lead->items->map(fn ($i) => $i->product_name.($i->pack ? " ({$i->pack})" : '')." x{$i->quantity}")->implode('; '),
                        $lead->message,
                    ]));
                }
            });

            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * Stop spreadsheet apps from running formulas typed into public forms.
     */
    public static function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function filtered(Request $request): Builder
    {
        $status = $request->query('status');

        return Lead::query()
            ->search($request->query('q'))
            ->when($status === 'spam', fn ($q) => $q->where('status', 'spam'))
            ->when($status && $status !== 'spam' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when(! $status || $status === 'all', fn ($q) => $q->where('status', '!=', 'spam'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->query('mine'), fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')));
    }
}
