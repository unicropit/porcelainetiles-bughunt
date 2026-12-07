@extends('layouts.admin')

@section('title', 'City pages')

@section('content')
    <div class="toolbar">
        <p class="muted">{{ number_format($pageCount) }} city pages are live ({{ $cities->where('is_active', true)->count() }} cities × {{ $templates->where('is_active', true)->count() }} collections), e.g. <a href="{{ url('/'.($templates->first()?->slug ?? 'pgvt-tiles').'-supplier-in-'.($cities->first()?->slug ?? 'ahmedabad')) }}" target="_blank" rel="noopener" class="link">/{{ $templates->first()?->slug ?? 'pgvt-tiles' }}-supplier-in-{{ $cities->first()?->slug ?? 'ahmedabad' }}</a>. The lead banner never shows on them.</p>
        <a href="{{ route('admin.cities.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> Add city</a>
    </div>

    <section class="card card--flush">
        <div class="card__head card__head--pad"><h3>Templates (one per tile collection)</h3><span class="muted">{city} {state} {keyword} {category} {delivery} are filled in per city</span></div>
        <table class="table">
            <thead><tr><th>Collection</th><th>Address</th><th>Text variants</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($templates as $t)
                    <tr>
                        <td data-label="Collection"><strong>{{ $t->keyword }}</strong><br><small class="muted">{{ $t->category?->name }}</small></td>
                        <td data-label="Address"><code>/{{ $t->slug }}-supplier-in-{city}</code><br><a href="{{ $t->hubUrl() }}" target="_blank" rel="noopener" class="link">Hub page</a></td>
                        <td data-label="Variants">{{ count((array) $t->intros) }} intros · {{ count((array) $t->bodies) }} texts · {{ count((array) $t->faqs) }} FAQs</td>
                        <td data-label="Status"><span class="pill {{ $t->is_active && $t->category?->is_active ? 'pill--ok' : '' }}">{{ $t->is_active ? ($t->category?->is_active ? 'On' : 'Collection hidden') : 'Off' }}</span></td>
                        <td><a href="{{ route('admin.cities.template', $t) }}" class="btn btn--outline btn--sm">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="card">
        <h3 class="card__title">Import cities from CSV</h3>
        <form method="post" action="{{ route('admin.cities.import') }}" enctype="multipart/form-data" class="import-form">
            @csrf
            <input type="file" name="csv" accept=".csv,text/csv" required aria-label="CSV file">
            <button class="btn btn--outline btn--sm" type="submit">Import</button>
        </form>
        <p class="field__hint">Columns (first row = header): <code>name, state, delivery_time, nearby, phone, areas, featured, active</code>. <code>nearby</code> is a list of city names separated by semicolons. Cities that already exist are updated.</p>
    </section>

    <form method="get" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search city or state" aria-label="Search cities">
        <button class="btn btn--outline btn--sm" type="submit">Search</button>
    </form>
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>City</th><th>State</th><th>Delivery</th><th>Visits (30 days)</th><th>Leads (30 days)</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($cities as $c)
                    <tr>
                        <td data-label="City"><a href="{{ route('admin.cities.edit', $c) }}" class="link"><strong>{{ $c->name }}</strong></a>@if ($c->is_featured) <span class="pill">Footer</span>@endif</td>
                        <td data-label="State">{{ $c->state ?: '—' }}</td>
                        <td data-label="Delivery">{{ $c->delivery_time ?: '—' }}</td>
                        <td data-label="Visits">{{ number_format($views[$c->slug] ?? 0) }}</td>
                        <td data-label="Leads">{{ number_format($leads[$c->slug] ?? 0) }}</td>
                        <td data-label="Status"><span class="pill {{ $c->is_active ? 'pill--ok' : '' }}">{{ $c->is_active ? ($c->noindex ? 'On · noindex' : 'On') : 'Off' }}</span></td>
                        <td><a href="{{ $c->hubUrl() }}" target="_blank" rel="noopener" class="link">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted empty">No cities yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
