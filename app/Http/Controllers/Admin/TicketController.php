<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\AccountController;
use App\Mail\CustomerNotice;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Support tickets from the customer dashboard (requirements 13.3). */
class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'open');
        $tickets = Ticket::with(['customer', 'assignee'])->withCount('messages')
            ->when(array_key_exists($status, Ticket::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")))
            ->orderByDesc('last_reply_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'status' => $status,
            'counts' => Ticket::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['customer', 'messages.user', 'assignee']);

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'team' => User::where('is_active', true)->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SALES])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['body' => 'required|string|max:5000', 'close' => 'nullable|boolean']);

        $ticket->messages()->create(['user_id' => $request->user()->id, 'author' => 'staff', 'body' => trim(strip_tags($data['body']))]);
        $ticket->update(['status' => $request->boolean('close') ? 'closed' : 'answered', 'last_reply_at' => now(), 'assigned_to' => $ticket->assigned_to ?? $request->user()->id]);

        $this->notifyCustomer($ticket, Str::limit($data['body'], 1200));

        return back()->with('status', 'Reply sent to the customer.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::STATUSES))],
            'assigned_to' => 'nullable|exists:users,id',
        ]);
        $changed = $ticket->status !== $data['status'];
        $ticket->update($data);
        if ($changed) {
            $this->notifyCustomer($ticket, 'Status changed to: '.$ticket->statusLabel().'.');
        }

        return back()->with('status', 'Ticket updated.');
    }

    private function notifyCustomer(Ticket $ticket, string $text): void
    {
        $customer = $ticket->customer;
        if (! $customer) {
            return;
        }
        $link = AccountController::magicUrl($customer);
        Notifier::email($customer->email, new CustomerNotice(
            "Update on your ticket {$ticket->reference}",
            $ticket->subject,
            [$text, 'Status: '.$ticket->statusLabel()],
            'Open my account',
            $link,
        ), 'ticket.staff_reply', $ticket);
        Notifier::whatsapp($customer->phone, (string) app(Settings::class)->get('wa_tpl_ticket'), [$customer->displayName(), $ticket->reference, $ticket->statusLabel(), $link], 'ticket.staff_reply', $ticket);
    }
}
