@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php($done = collect($checklist)->filter()->count())
    <div class="welcome">
        <div>
            <h2>Welcome, {{ auth()->user()->name }}</h2>
            <p>This is the foundation of the new {{ $settings->get('site_name') }} website. Leads, customer journeys and analytics will appear here as the next phases go live.</p>
        </div>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn--primary">View website <x-icon name="external" :size="16" /></a>
    </div>

    <div class="stats">
        <a class="stat stat--hot" href="{{ route('admin.leads.index', ['status' => 'new']) }}"><span class="stat__label">New leads to handle</span><strong class="stat__value">{{ $stats['new_leads'] }}</strong></a>
        <a class="stat" href="{{ route('admin.leads.index', ['from' => now()->subDays(7)->toDateString()]) }}"><span class="stat__label">Leads, last 7 days</span><strong class="stat__value">{{ $stats['leads_week'] }}</strong></a>
        <a class="stat" href="{{ auth()->user()->isAdmin() ? route('admin.products.index') : '#' }}"><span class="stat__label">Live products</span><strong class="stat__value">{{ $stats['products'] }}</strong></a>
        <a class="stat" href="{{ auth()->user()->isAdmin() ? route('admin.products.index', ['status' => 'no-image']) : '#' }}"><span class="stat__label">Products without photo</span><strong class="stat__value">{{ $stats['no_photo'] }}</strong></a>


    </div>

    @if ($myFollowUps->isNotEmpty())
        <section class="card card--flush dash-links">
            <div class="card__head card__head--pad"><h3>Your follow-ups due today</h3><a href="{{ route('admin.followups.index') }}" class="link">All follow-ups →</a></div>
            @include('admin.followups.list', ['items' => $myFollowUps])
        </section>
    @endif

    <div class="grid-2 dash-traffic">
        <section class="card">
            <div class="card__head">
                <h3>Website traffic</h3>
                <a href="{{ route('admin.visitors.index') }}" class="link">Visitor journeys →</a>
            </div>
            <div class="traffic">
                <div><span class="live-dot"><span></span> On the site now</span><strong>{{ $traffic['online'] }}</strong></div>
                <div><span class="muted">Visitors today</span><strong>{{ $traffic['today'] }}</strong></div>
            </div>
        </section>
        <section class="card">
            <div class="card__head"><h3>Most viewed products · 7 days</h3></div>
            @if ($traffic['top']->isEmpty())
                <p class="muted">No product views yet.</p>
            @else
                <ol class="top-list">
                    @foreach ($traffic['top'] as $row)
                        @if ($row->product)<li><a href="{{ $row->product->url() }}" target="_blank" rel="noopener" class="link">{{ $row->product->name }}</a><span class="muted">{{ $row->views }} views</span></li>@endif
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    @if ($linkOpens->isNotEmpty())
        <section class="card dash-links">
            <div class="card__head"><h3>Recently opened links</h3><a href="{{ route('admin.links.index', ['status' => 'opened']) }}" class="link">All links →</a></div>
            <ul class="link-list">
                @foreach ($linkOpens as $open)
                    <li>
                        <strong>{{ $open->link->customer?->name ?? 'Campaign visitor' }}</strong> opened
                        <a href="{{ route('admin.links.show', $open->link) }}" class="link">{{ $open->link->label }}</a>
                        <small class="muted">· {{ $open->opened_at->diffForHumans() }} · {{ ucfirst($open->device ?? '') }}@if ($open->new_device) · new device @endif</small>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card card--flush dash-leads">
        <div class="card__head card__head--pad">
            <h3>Latest enquiries</h3>
            <a href="{{ route('admin.leads.index') }}" class="link">View all leads →</a>
        </div>
        <table class="table">
            <tbody>
                @forelse ($recentLeads as $lead)
                    <tr class="{{ $lead->status === 'new' ? 'is-new' : '' }}">
                        <td data-label="Lead"><a href="{{ route('admin.leads.show', $lead) }}" class="ref">{{ $lead->reference }}</a></td>
                        <td data-label="Contact"><strong>{{ $lead->name }}</strong> <small class="muted">{{ $lead->phone }}</small></td>
                        <td data-label="Type">{{ $lead->typeLabel() }}</td>
                        <td data-label="Products">{{ \Illuminate\Support\Str::limit($lead->items->pluck('product_name')->implode(', '), 40) ?: '—' }}</td>
                        <td data-label="Status"><span class="pill pill--st-{{ $lead->status }}">{{ $lead->statusLabel() }}</span></td>
                        <td data-label="Received">{{ $lead->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td class="empty-row">No enquiries yet — they appear here as soon as someone submits a form or the enquiry cart.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="grid-2">
        <section class="card">
            <div class="card__head">
                <h3>Launch checklist</h3>
                <span class="pill {{ $done === count($checklist) ? 'pill--ok' : '' }}">{{ $done }}/{{ count($checklist) }}</span>
            </div>
            <ul class="checklist">
                @foreach ($checklist as $label => $ok)
                    <li class="{{ $ok ? 'is-done' : '' }}">
                        <span class="checklist__mark"><x-icon :name="$ok ? 'check' : 'x'" :size="14" /></span>
                        {{ $label }}
                    </li>
                @endforeach
            </ul>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.settings.edit', 'contact') }}" class="btn btn--outline btn--sm">Complete settings</a>
            @endif
        </section>

        <section class="card">
            <div class="card__head"><h3>Roadmap</h3></div>
            <ol class="roadmap">
                <li class="is-done"><strong>Phase 1</strong> Foundation, theme, admin &amp; settings</li>
                <li class="is-done"><strong>Phase 2</strong> Product catalogue with enquiry &amp; WhatsApp buttons</li>
                <li class="is-done"><strong>Phase 3</strong> Enquiry cart and lead capture</li>
                <li class="is-done"><strong>Phase 4</strong> Visitor tracking &amp; customer journey</li>
                <li class="is-done"><strong>Phase 5</strong> Personal tracked links (WhatsApp / SMS / email)</li>
                <li class="is-done"><strong>Phase 6</strong> Analytics dashboard</li>
                <li class="is-done"><strong>Phase 7</strong> Sales CRM workflow</li>
                <li><strong>Phase 8</strong> Hardening &amp; launch</li>
            </ol>
        </section>
    </div>
@endsection
