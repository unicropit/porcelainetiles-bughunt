@extends('layouts.admin')

@section('title', 'Leads')

@section('content')
    @php($status = request('status', 'all'))
    <nav class="tabs" aria-label="Lead status">
        <a href="{{ route('admin.leads.index', request()->except('status', 'page')) }}" class="tabs__link {{ $status === 'all' ? 'is-active' : '' }}">All <span class="count">{{ $counts->sum() }}</span></a>
        @foreach (\App\Models\Lead::STATUSES as $key => $label)
            @continue($key === 'spam')
            <a href="{{ route('admin.leads.index', ['status' => $key] + request()->except('status', 'page')) }}" class="tabs__link {{ $status === $key ? 'is-active' : '' }}">{{ $label }} <span class="count">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
        @if ($spamCount)
            <a href="{{ route('admin.leads.index', ['status' => 'spam']) }}" class="tabs__link tabs__link--muted {{ $status === 'spam' ? 'is-active' : '' }}">Spam <span class="count">{{ $spamCount }}</span></a>
        @endif
    </nav>

    <form method="get" class="filter-bar">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, phone, company, reference, product…" aria-label="Search leads">
        <select name="type" aria-label="Type">
            <option value="">All types</option>
            @foreach (\App\Models\Lead::TYPES as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" aria-label="From date">
        <input type="date" name="to" value="{{ request('to') }}" aria-label="To date">
        <label class="check"><input type="checkbox" name="mine" value="1" @checked(request('mine'))> Assigned to me</label>
        <button class="btn btn--outline" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'type', 'from', 'to', 'mine']))<a href="{{ route('admin.leads.index', array_filter(['status' => request('status')])) }}" class="btn btn--ghost">Clear</a>@endif
        <a href="{{ route('admin.leads.export', request()->query()) }}" class="btn btn--outline filter-bar__add"><x-icon name="file" :size="16" /> Export CSV</a>
    </form>

    <p class="muted result-line">{{ $leads->total() }} {{ \Illuminate\Support\Str::plural('lead', $leads->total()) }}</p>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Lead</th><th>Contact</th><th>Type</th><th>Products</th><th>Status</th><th>Received</th></tr></thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr class="{{ $lead->status === 'new' ? 'is-new' : '' }}">
                        <td data-label="Lead"><a href="{{ route('admin.leads.show', $lead) }}" class="ref">{{ $lead->reference }}</a></td>
                        <td data-label="Contact">
                            <a href="{{ route('admin.leads.show', $lead) }}"><strong>{{ $lead->name }}</strong></a>
                            <small class="muted block">{{ collect([$lead->company, $lead->phone, $lead->location()])->filter()->implode(' · ') }}</small>
                        </td>
                        <td data-label="Type"><span class="pill pill--type-{{ $lead->type }}">{{ $lead->typeLabel() }}</span>@if ($lead->status === 'spam' && $lead->spam_reason)<br><small class="muted">{{ $lead->spam_reason }}</small>@endif</td>
                        <td data-label="Products">
                            @if ($lead->items_count)
                                {{ \Illuminate\Support\Str::limit($lead->items->first()->product_name, 28) }}@if ($lead->items_count > 1) <span class="muted">+{{ $lead->items_count - 1 }}</span>@endif
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td data-label="Status">
                            <span class="pill pill--st-{{ $lead->status }}">{{ $lead->statusLabel() }}</span>
                            @if ($lead->assignee)<small class="muted block">{{ $lead->assignee->name }}</small>@endif
                        </td>
                        <td data-label="Received"><span title="{{ $lead->created_at->format('d M Y, h:i A') }}">{{ $lead->created_at->diffForHumans() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No leads yet. Enquiries from the website appear here the moment they are submitted.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $leads->links() }}
@endsection
