@extends('layouts.admin')

@section('title', 'Seasons & festivals')

@section('content')
    <div class="toolbar">
        <p class="muted">During each window the chosen collections and products rank higher in “Recommended for you” and “Trending” — e.g. Diwali renovation season, monsoon anti-skid demand. Leave regions empty for all of India.</p>
        <a href="{{ route('admin.season-boosts.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> Add season</a>
    </div>
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Season</th><th>Window</th><th>Regions</th><th>Collections</th><th>Boost</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($boosts as $b)
                    <tr>
                        <td data-label="Season"><a href="{{ route('admin.season-boosts.edit', $b) }}" class="link"><strong>{{ $b->name }}</strong></a></td>
                        <td data-label="Window">{{ \Illuminate\Support\Carbon::createFromFormat('m-d', $b->starts_md)->format('d M') }} → {{ \Illuminate\Support\Carbon::createFromFormat('m-d', $b->ends_md)->format('d M') }}</td>
                        <td data-label="Regions">{{ $b->regions ? implode(', ', $b->regions) : 'All' }}</td>
                        <td data-label="Collections">{{ collect((array) $b->category_ids)->map(fn ($id) => $categories[$id] ?? null)->filter()->implode(', ') ?: '—' }}@if ($b->product_ids) <span class="muted">+ {{ count($b->product_ids) }} products</span>@endif</td>
                        <td data-label="Boost">+{{ (float) $b->boost }}</td>
                        <td data-label="Status"><span class="pill {{ $b->is_active && $b->isOn() ? 'pill--ok' : '' }}">{{ ! $b->is_active ? 'Off' : ($b->isOn() ? 'On now' : 'Waiting') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted empty">No seasons yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
