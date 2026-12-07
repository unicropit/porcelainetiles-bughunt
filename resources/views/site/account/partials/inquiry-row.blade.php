@php($unreadCount = $lead->messages->where('author', 'staff')->whereNull('read_at')->count())
<a href="{{ route('account.inquiry', $lead->reference) }}" class="acct-row">
    <span class="acct-row__main">
        <strong>{{ $lead->items->pluck('product_name')->implode(', ') ?: $lead->typeLabel() }}</strong>
        <small>{{ $lead->reference }} · {{ $lead->created_at->format('j M Y') }}@if ($lead->items->first()?->pack) · {{ $lead->items->first()->pack }}@endif</small>
    </span>
    @if ($unreadCount)<span class="pill pill--new">{{ $unreadCount }} new</span>@endif
    <span class="pill">{{ \App\Models\Lead::STATUSES[$lead->status] ?? ucfirst($lead->status) }}</span>
</a>
