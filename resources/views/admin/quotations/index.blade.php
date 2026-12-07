@extends('layouts.admin')

@php use App\Support\Money; @endphp

@section('title', 'Quotations')

@section('content')
    <div class="stats">
        @foreach (['sent' => 'Sent', 'viewed' => 'Viewed', 'accepted' => 'Accepted', 'draft' => 'Drafts'] as $key => $label)
            <a class="stat" href="{{ route('admin.quotations.index', ['status' => $key]) }}">
                <span class="stat__label">{{ $label }}</span>
                <strong class="stat__value stat__value--sm">{{ (int) ($totals[$key]->n ?? 0) }}</strong>
                <span class="muted">{{ Money::inr($totals[$key]->value ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <form method="get" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search number, customer or company…" aria-label="Search quotations">
        <select name="status" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Models\Quotation::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn btn--outline" type="submit">Filter</button>
        @if (in_array(auth()->user()->role, ['admin', 'sales'], true))
            <a href="{{ route('admin.quotations.create') }}" class="btn btn--primary filter-bar__add"><x-icon name="plus" :size="16" /> New quotation</a>
        @endif
    </form>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Number</th><th>Customer</th><th class="num">Total</th><th>Status</th><th>Valid until</th><th>By</th></tr></thead>
            <tbody>
                @forelse ($quotations as $q)
                    <tr>
                        <td data-label="Number"><a href="{{ route('admin.quotations.show', $q) }}" class="ref">{{ $q->number }}</a>@if ($q->lead)<small class="muted block">{{ $q->lead->reference }}</small>@endif</td>
                        <td data-label="Customer"><strong>{{ $q->customer_name }}</strong>@if ($q->customer_company)<small class="muted block">{{ $q->customer_company }}</small>@endif</td>
                        <td class="num" data-label="Total"><strong>{{ Money::inr($q->total) }}</strong></td>
                        <td data-label="Status"><span class="pill pill--q-{{ $q->status }}">{{ $q->statusLabel() }}</span>@if ($q->views_count)<small class="muted block">viewed {{ $q->views_count }}×</small>@endif</td>
                        <td data-label="Valid until">{{ $q->valid_until?->format('d M Y') ?? '—' }}@if ($q->isExpired() && ! in_array($q->status, ['accepted', 'declined'])) <span class="pill pill--off">Expired</span>@endif</td>
                        <td data-label="By">{{ $q->creator?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No quotations yet. Open a lead and click "Create quotation" — its products are filled in for you.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotations->links() }}
@endsection
