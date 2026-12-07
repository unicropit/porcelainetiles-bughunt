@extends('layouts.admin')

@section('title', 'Visitor journeys')

@section('content')
    <form method="get" class="filter-bar">
        <select name="who" aria-label="Visitors">
            <option value="">All visitors</option>
            <option value="known" @selected(request('who') === 'known')>Known customers</option>
            <option value="anonymous" @selected(request('who') === 'anonymous')>Anonymous (not enquired yet)</option>
            <option value="returning" @selected(request('who') === 'returning')>Returning visitors</option>
        </select>
        <select name="source" aria-label="First source">
            <option value="">Any source</option>
            @foreach ($sources as $source)<option value="{{ $source }}" @selected(request('source') === $source)>{{ ucfirst($source) }}</option>@endforeach
        </select>
        <button class="btn btn--outline" type="submit">Filter</button>
        @if (request()->hasAny(['who', 'source']))<a href="{{ route('admin.visitors.index') }}" class="btn btn--ghost">Clear</a>@endif
        <span class="live-dot filter-bar__add"><span></span> {{ $online }} on the site now</span>
    </form>

    <p class="muted result-line">Every browser gets an anonymous token on its first visit. When the person enquires, their whole history joins their customer profile.</p>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Visitor</th><th>Last seen</th><th>Visits</th><th>Pages</th><th>Most viewed product</th><th>First came from</th><th>Device</th></tr></thead>
            <tbody>
                @forelse ($visitors as $visitor)
                    @php($top = $topProducts[$visitor->id] ?? null)
                    <tr>
                        <td data-label="Visitor">
                            @if ($visitor->customer)
                                <a href="{{ route('admin.customers.show', $visitor->customer) }}"><strong>{{ $visitor->customer->name }}</strong></a>
                                <span class="pill pill--ok">Customer</span>
                            @else
                                <a href="{{ route('admin.visitors.show', $visitor) }}"><strong>Visitor #{{ $visitor->id }}</strong></a>
                                <span class="pill">Anonymous</span>
                            @endif
                        </td>
                        <td data-label="Last seen">{{ $visitor->last_seen_at?->diffForHumans() }}</td>
                        <td data-label="Visits">{{ $visitor->visits_count }}@if ($visitor->visits_count > 1) <span class="pill pill--sales">Returning</span>@endif</td>
                        <td data-label="Pages">{{ $visitor->pageviews_count }}</td>
                        <td data-label="Most viewed">{{ $top?->product?->name ?? '—' }}@if ($top && $top->views > 1) <span class="muted">×{{ $top->views }}</span>@endif</td>
                        <td data-label="Source">{{ ucfirst($visitor->first_source ?? 'direct') }}</td>
                        <td data-label="Device">{{ ucfirst($visitor->device ?? '—') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No visitors recorded yet. Journeys appear as soon as people browse the website (your own visits while signed in are not counted).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $visitors->links() }}
@endsection
