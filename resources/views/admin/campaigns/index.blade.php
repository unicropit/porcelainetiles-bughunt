@extends('layouts.admin')

@section('title', 'Campaigns')

@section('content')
    <div class="toolbar">
        <p class="muted">Each visitor sees the highest-priority campaign whose rules all match (region, audience, day, time, dates). If none match, the <a href="{{ route('admin.banners.index') }}" class="link">default banners</a> show.</p>
        <a href="{{ route('admin.campaigns.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> New campaign</a>
    </div>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Campaign</th><th>Status</th><th>Priority</th><th>Who & where</th><th>When</th><th>Banners</th><th>Views</th><th>Clicks</th><th>Leads</th><th>Conversion</th><th></th></tr></thead>
            <tbody>
                @forelse ($campaigns as $c)
                    @php
                        $clickCount = (int) ($clicks['campaign:'.$c->id] ?? 0);
                        $where = collect([implode(', ', (array) $c->countries), implode(', ', (array) $c->states), implode(', ', (array) $c->cities)])->filter()->implode(' · ');
                        $who = collect((array) $c->audience)->map(fn ($a) => \App\Models\Campaign::AUDIENCES[$a] ?? $a)->implode(', ');
                    @endphp
                    <tr>
                        <td data-label="Campaign"><a href="{{ route('admin.campaigns.edit', $c) }}" class="link"><strong>{{ $c->name }}</strong></a>@if ($c->offer_text)<br><small class="muted">{{ $c->offer_text }}</small>@endif</td>
                        <td data-label="Status"><span class="pill {{ $c->statusLabel() === 'Running' ? 'pill--ok' : '' }}">{{ $c->statusLabel() }}</span></td>
                        <td data-label="Priority">{{ $c->priority }}</td>
                        <td data-label="Who & where">{{ $who ?: 'Everyone' }}<br><small class="muted">{{ $where ?: 'All regions' }}</small></td>
                        <td data-label="When"><small>{{ $c->starts_at?->format('d M Y') ?? 'Now' }} → {{ $c->ends_at?->format('d M Y') ?? 'no end' }}@if ($c->days)<br>{{ collect($c->days)->map(fn ($d) => \App\Models\Campaign::DAYS[$d] ?? $d)->implode(' ') }}@endif @if ($c->time_from || $c->time_to)<br>{{ $c->time_from ?: '00:00' }}–{{ $c->time_to ?: '23:59' }}@endif</small></td>
                        <td data-label="Banners">{{ $c->banners_count }}</td>
                        <td data-label="Views">{{ number_format($c->views) }}</td>
                        <td data-label="Clicks">{{ number_format($clickCount) }}</td>
                        <td data-label="Leads">{{ number_format($c->leads) }}</td>
                        <td data-label="Conversion">{{ $c->views ? round($c->leads / $c->views * 100, 1).'%' : '—' }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.campaigns.duplicate', $c) }}">@csrf<button class="btn btn--ghost btn--sm" type="submit">Duplicate</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="muted empty">No campaigns yet. Create one for a festival offer, a region or business buyers.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
