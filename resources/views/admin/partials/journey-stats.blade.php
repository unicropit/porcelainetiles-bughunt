<div class="stats stats--journey">
    <div class="stat"><span class="stat__label">First visit</span><strong class="stat__value stat__value--sm">{{ $stats['first_seen']?->format('d M Y') ?? '—' }}</strong></div>
    <div class="stat"><span class="stat__label">Last seen on site</span><strong class="stat__value stat__value--sm">{{ $stats['last_seen']?->diffForHumans() ?? '—' }}</strong></div>
    <div class="stat"><span class="stat__label">Visits · pages</span><strong class="stat__value stat__value--sm">{{ $stats['visits'] }} · {{ $stats['pageviews'] }}</strong></div>
    <div class="stat"><span class="stat__label">Time on site</span><strong class="stat__value stat__value--sm">{{ \App\Support\Journey::duration($stats['seconds']) }}</strong></div>
</div>
@if ($stats['sources'] || $stats['devices'])
    <p class="muted journey-sub">Came from {{ implode(', ', array_map('ucfirst', $stats['sources'])) ?: 'direct' }} · on {{ implode(', ', $stats['devices']) ?: '—' }}@if ($stats['returning']) · <strong>returning visitor</strong>@endif</p>
@endif
