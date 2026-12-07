@extends('layouts.admin')

@section('title', 'Tracked links')

@section('content')
    <div class="stats">
        @foreach (\App\Models\TrackedLink::CHANNELS as $key => $label)
            @php($row = $byChannel[$key] ?? null)
            <a class="stat" href="{{ route('admin.links.index', ['channel' => $key]) }}">
                <span class="stat__label">{{ $label }}</span>
                <strong class="stat__value stat__value--sm">{{ (int) ($row->opened ?? 0) }} / {{ (int) ($row->sent ?? 0) }} opened</strong>
                <span class="muted">{{ $row && $row->sent ? round($row->opened / $row->sent * 100) : 0 }}% open rate</span>
            </a>
        @endforeach
    </div>

    <div class="lead-grid">
        <div class="lead-grid__main">
            <form method="get" class="filter-bar">
                <select name="type" aria-label="Type">
                    <option value="">All links</option>
                    <option value="personal" @selected(request('type') === 'personal')>Personal (to a customer)</option>
                    <option value="campaign" @selected(request('type') === 'campaign')>Campaign</option>
                </select>
                <select name="status" aria-label="Status">
                    <option value="">Opened or not</option>
                    <option value="opened" @selected(request('status') === 'opened')>Opened</option>
                    <option value="unopened" @selected(request('status') === 'unopened')>Not opened yet</option>
                </select>
                <select name="channel" aria-label="Channel">
                    <option value="">Any channel</option>
                    @foreach (\App\Models\TrackedLink::CHANNELS as $key => $label)<option value="{{ $key }}" @selected(request('channel') === $key)>{{ $label }}</option>@endforeach
                </select>
                <label class="check"><input type="checkbox" name="mine" value="1" @checked(request('mine'))> Made by me</label>
                <button class="btn btn--outline" type="submit">Filter</button>
            </form>

            <div class="card card--flush">
                <table class="table">
                    <thead><tr><th>Link</th><th>For</th><th>Channel</th><th>Opens</th><th>Sent</th></tr></thead>
                    <tbody>
                        @forelse ($links as $link)
                            <tr>
                                <td data-label="Link"><a href="{{ route('admin.links.show', $link) }}"><strong>{{ $link->label }}</strong></a>@if ($link->isExpired()) <span class="pill pill--off">Expired</span>@endif</td>
                                <td data-label="For">@if ($link->customer)<a href="{{ route('admin.customers.show', $link->customer) }}" class="link">{{ $link->customer->name }}</a>@else<span class="muted">Campaign</span>@endif</td>
                                <td data-label="Channel">{{ $link->channelLabel() }}</td>
                                <td data-label="Opens">@if ($link->opens_count)<strong>{{ $link->opens_count }}</strong> <small class="muted">last {{ $link->last_opened_at->diffForHumans() }}</small>@else<span class="muted">Not yet</span>@endif</td>
                                <td data-label="Sent">{{ $link->created_at->diffForHumans() }}<small class="muted block">{{ $link->creator?->name }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">No links yet. Open a customer or lead and use "Send a tracked link", or make a campaign link here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $links->links() }}
        </div>
        <aside class="lead-grid__side">
            <section class="card">
                <h3 class="card__title">New campaign link</h3>
                <p class="field__hint">For WhatsApp status, broadcasts, posters or ads. Visits are tracked and credited to this link.</p>
                @include('admin.partials.link-form', ['linkTargets' => $targets])
            </section>
        </aside>
    </div>
@endsection
