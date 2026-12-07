@extends('layouts.admin')

@section('title', 'Support tickets')

@section('content')
    <div class="toolbar">
        <nav class="seg-tabs" aria-label="Ticket status">
            @foreach (\App\Models\Ticket::STATUSES + ['all' => 'All'] as $key => $label)
                <a href="{{ route('admin.tickets.index', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">{{ $label }}@if ($key !== 'all' && ($counts[$key] ?? 0)) <span class="pill">{{ $counts[$key] }}</span>@endif</a>
            @endforeach
        </nav>
        <form method="get" class="filter-bar filter-bar--inline">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Ticket number or subject" aria-label="Search tickets">
        </form>
    </div>

    <p class="muted result-line">Customers open tickets from their dashboard. Your reply is shown there and emailed to them.</p>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Ticket</th><th>Subject</th><th>Customer</th><th>Category</th><th>Status</th><th>Assigned</th><th>Last reply</th></tr></thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr>
                        <td data-label="Ticket"><a href="{{ route('admin.tickets.show', $ticket) }}" class="ref">{{ $ticket->reference }}</a></td>
                        <td data-label="Subject"><a href="{{ route('admin.tickets.show', $ticket) }}">{{ \Illuminate\Support\Str::limit($ticket->subject, 60) }}</a> <span class="muted">({{ $ticket->messages_count }})</span></td>
                        <td data-label="Customer">@if ($ticket->customer)<a href="{{ route('admin.customers.show', $ticket->customer) }}" class="link">{{ $ticket->customer->displayName() }}</a>@else — @endif</td>
                        <td data-label="Category">{{ \App\Models\Ticket::CATEGORIES[$ticket->category] ?? '—' }}</td>
                        <td data-label="Status"><span class="pill pill--tk-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                        <td data-label="Assigned">{{ $ticket->assignee?->name ?? '—' }}</td>
                        <td data-label="Last reply">{{ ($ticket->last_reply_at ?? $ticket->created_at)->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted empty">No tickets here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
@endsection
