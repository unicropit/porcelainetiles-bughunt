@extends('layouts.admin')

@section('title', 'Customers')

@section('content')
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, phone, email, company, city…" aria-label="Search customers">
        <select name="source" aria-label="First enquiry type">
            <option value="">Any first enquiry</option>
            @foreach (\App\Models\Lead::TYPES as $key => $label)<option value="{{ $key }}" @selected(request('source') === $key)>{{ $label }}</option>@endforeach
        </select>
        <select name="temp" aria-label="Lead score">
            <option value="">Any score</option>
            <option value="hot" @selected(request('temp') === 'hot')>🔥 Hot (60+)</option>
            <option value="warm" @selected(request('temp') === 'warm')>Warm (25–59)</option>
            <option value="cold" @selected(request('temp') === 'cold')>Cold (under 25)</option>
        </select>
        @if ($states->isNotEmpty())
            <select name="state" aria-label="State">
                <option value="">Any state</option>
                @foreach ($states as $state)<option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>@endforeach
            </select>
        @endif
        <select name="account" aria-label="Account">
            <option value="">Any account</option>
            <option value="verified" @selected(request('account') === 'verified')>Verified account</option>
            <option value="subscribed" @selected(request('account') === 'subscribed')>Subscribed to offers</option>
        </select>
        <label class="check"><input type="checkbox" name="active" value="7" @checked(request('active') === '7')> On site in last 7 days</label>
        <select name="sort" aria-label="Sort">
            <option value="">Last on site first</option>
            <option value="lead" @selected(request('sort') === 'lead')>Last inquiry first</option>
            <option value="score" @selected(request('sort') === 'score')>Highest score first</option>
        </select>
        <button class="btn btn--outline" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'source', 'temp', 'sort', 'state', 'account', 'active']))<a href="{{ route('admin.customers.index') }}" class="btn btn--ghost">Clear</a>@endif
    </form>

    <p class="muted result-line">{{ $customers->total() }} {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }} · people are matched by phone number or email, so repeat enquiries join the same customer.</p>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Score</th><th>Customer</th><th>Phone</th><th>Location</th><th>Enquiries</th><th>First enquiry</th><th>Last enquiry</th><th>Last on site</th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td data-label="Score"><span class="temp temp--{{ $customer->temperature() }}" title="{{ ucfirst($customer->temperature()) }}">{{ $customer->score }}</span></td>
                        <td data-label="Customer">
                            <a href="{{ route('admin.customers.show', $customer) }}"><strong>{{ $customer->name }}</strong></a>
                            @if ($customer->company)<small class="muted block">{{ $customer->company }}</small>@endif
                        </td>
                        <td data-label="Phone">{{ $customer->phone ?: '—' }}@if ($customer->email)<small class="muted block">{{ $customer->email }}</small>@endif</td>
                        <td data-label="Location">{{ $customer->location() ?: '—' }}</td>
                        <td data-label="Enquiries"><strong>{{ $customer->leads_count }}</strong></td>
                        <td data-label="First enquiry">{{ \App\Models\Lead::TYPES[$customer->first_source] ?? '—' }}</td>
                        <td data-label="Last enquiry">{{ $customer->last_lead_at?->diffForHumans() ?? '—' }}</td>
                        <td data-label="Last on site">{{ $customer->last_visit_at ? \Illuminate\Support\Carbon::parse($customer->last_visit_at)->diffForHumans() : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">No customers yet. They are created automatically from website enquiries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $customers->links() }}
@endsection
