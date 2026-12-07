@extends('layouts.admin')

@section('title', 'Analytics')

@section('content')
    @php
        $q = request()->only('range', 'from', 'to');
        $fmtDelta = function ($d) {
            if ($d === null) return ['new', 'is-up'];
            if ($d == 0) return ['no change', 'is-flat'];
            return [($d > 0 ? '▲ ' : '▼ ').abs($d).'%', $d > 0 ? 'is-up' : 'is-down'];
        };
        $tiles = [
            ['visitors', 'Visitors', ''],
            ['leads', 'Enquiries', ''],
            ['conversion', 'Visitor → enquiry', '%'],
            ['cart_adds', 'Enquiry-cart adds', ''],
            ['whatsapp', 'WhatsApp clicks', ''],
            ['link_opens', 'Tracked link opens', ''],
        ];
    @endphp

    {{-- One filter row scopes everything below --}}
    <div class="an-filters">
        <nav class="seg-tabs" aria-label="Date range">
            @foreach ($ranges as $key => $label)
                <a href="{{ route('admin.analytics', ['range' => $key]) }}" class="{{ $range === (string) $key ? 'is-active' : '' }}" @if ($range === (string) $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="get" class="an-custom">
            <input type="hidden" name="range" value="custom">
            <label class="sr-only" for="an-from">From</label>
            <input id="an-from" type="date" name="from" value="{{ $a->from->toDateString() }}" max="{{ today()->toDateString() }}">
            <span class="muted">to</span>
            <label class="sr-only" for="an-to">To</label>
            <input id="an-to" type="date" name="to" value="{{ $a->to->toDateString() }}" max="{{ today()->toDateString() }}">
            <button class="btn btn--outline btn--sm" type="submit">Apply</button>
        </form>
        <details class="an-export">
            <summary class="btn btn--outline btn--sm"><x-icon name="file" :size="14" /> Export CSV</summary>
            <div class="an-export__menu">
                <a href="{{ route('admin.analytics.export', ['report' => 'daily'] + $q) }}">Daily visitors &amp; enquiries</a>
                <a href="{{ route('admin.analytics.export', ['report' => 'products'] + $q) }}">Product engagement</a>
                <a href="{{ route('admin.analytics.export', ['report' => 'sources'] + $q) }}">Traffic sources</a>
                <a href="{{ route('admin.analytics.export', ['report' => 'locations'] + $q) }}">Enquiries by state</a>
            </div>
        </details>
    </div>
    <p class="muted an-period">{{ $a->from->format('d M Y') }} – {{ $a->to->format('d M Y') }} · compared with the previous {{ $a->days() }} {{ \Illuminate\Support\Str::plural('day', $a->days()) }}</p>

    <div class="kpis">
        @foreach ($tiles as [$key, $label, $unit])
            @php([$deltaText, $deltaClass] = $fmtDelta($deltas[$key]))
            <div class="kpi">
                <span class="kpi__label">{{ $label }}</span>
                <strong class="kpi__value">{{ is_float($kpis[$key]) ? number_format($kpis[$key], 1) : number_format($kpis[$key]) }}{{ $unit }}</strong>
                <span class="kpi__delta {{ $deltaClass }}">{{ $deltaText }}</span>
            </div>
        @endforeach
    </div>

    <section class="card an-card">
        <div class="card__head"><h3>Every day</h3><span class="muted">hover a day for its number</span></div>
        <div class="an-two">
            <x-chart.columns :points="$daily" key="visitors" title="Visitors per day" />
            <x-chart.columns :points="$daily" key="leads" title="Enquiries per day" />
        </div>
        <details class="an-table">
            <summary>Show as a table</summary>
            <table class="table table--compact">
                <thead><tr><th>Date</th><th>Visitors</th><th>Enquiries</th></tr></thead>
                <tbody>@foreach (array_reverse($daily) as $d)<tr><td>{{ $d['label'] }}</td><td>{{ $d['visitors'] }}</td><td>{{ $d['leads'] }}</td></tr>@endforeach</tbody>
            </table>
        </details>
    </section>

    <div class="an-grid">
        <section class="card an-card">
            <div class="card__head"><h3>Funnel</h3><span class="muted">unique visitors</span></div>
            @if ($forms['started'])
                <p class="muted an-forms">{{ $forms['started'] }} {{ \Illuminate\Support\Str::plural('visitor', $forms['started']) }} started filling a form · <strong>{{ $forms['abandoned'] }} didn't send it</strong> — see them in Visitor journeys.</p>
            @endif
            <ol class="funnel">
                @foreach ($funnel as $i => $step)
                    <li class="funnel__step" tabindex="0" data-tip="{{ number_format($step['count']) }} · {{ $step['rate'] }}% of visitors" data-tip-label="{{ $step['label'] }}">
                        <div class="funnel__top"><span>{{ $step['label'] }}</span><strong>{{ number_format($step['count']) }}</strong></div>
                        <span class="funnel__track"><span class="funnel__bar" style="width: {{ max(1.5, $step['rate']) }}%"></span></span>
                        <small class="muted">{{ $step['rate'] }}% of visitors @if ($i) · {{ $step['step'] }}% of the step before @endif</small>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="card an-card">
            <div class="card__head"><h3>Where visitors come from</h3></div>
            <x-chart.bars :rows="$sources->map(fn ($s) => ['label' => ucfirst($s['source']), 'value' => $s['visitors'], 'note' => $s['leads'].' '.\Illuminate\Support\Str::plural('enquiry', $s['leads']).' · '.$s['conversion'].'%'])" />
            @if ($campaigns->isNotEmpty())
                <h4 class="card__subtitle">Campaigns (utm_campaign)</h4>
                <table class="table table--compact">
                    <thead><tr><th>Campaign</th><th>Source / medium</th><th>Visitors</th></tr></thead>
                    <tbody>@foreach ($campaigns as $c)<tr><td>{{ $c->utm_campaign }}</td><td>{{ $c->utm_source }}{{ $c->utm_medium ? ' / '.$c->utm_medium : '' }}</td><td>{{ $c->visitors }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        </section>
    </div>

    <section class="card card--flush an-card">
        <div class="card__head card__head--pad"><h3>Products</h3><span class="muted">interest vs enquiries — spot products people look at but don't ask about</span></div>
        <div class="table-scroll">
            <table class="table">
                <thead><tr><th>Product</th><th class="num">Views</th><th class="num">Viewers</th><th class="num">Avg time</th><th class="num">Cart adds</th><th class="num">WhatsApp / call</th><th class="num">Enquiries</th><th class="num">Viewer → enquiry</th></tr></thead>
                <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td data-label="Product"><a href="{{ $p['product']->url() }}" target="_blank" rel="noopener" class="link">{{ $p['product']->name }}</a><small class="muted block">{{ $p['product']->category?->name }}</small></td>
                            <td class="num" data-label="Views">{{ $p['views'] }}</td>
                            <td class="num" data-label="Viewers">{{ $p['viewers'] }}</td>
                            <td class="num" data-label="Avg time">{{ $p['avg_seconds'] ? \App\Support\Journey::duration($p['avg_seconds']) : '—' }}</td>
                            <td class="num" data-label="Cart adds">{{ $p['cart'] ?: '—' }}</td>
                            <td class="num" data-label="WhatsApp / call">{{ $p['contacts'] ?: '—' }}</td>
                            <td class="num" data-label="Enquiries"><strong>{{ $p['enquiries'] ?: '—' }}</strong></td>
                            <td class="num" data-label="Viewer → enquiry">{{ $p['viewers'] ? $p['conversion'].'%' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">No product activity in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="an-grid">
        <section class="card an-card">
            <div class="card__head"><h3>Category interest</h3><span class="muted">product views</span></div>
            <x-chart.bars :rows="$categoryStats->map(fn ($c) => ['label' => $c->name, 'value' => $c->views, 'note' => $c->viewers.' '.\Illuminate\Support\Str::plural('viewer', $c->viewers)])" />
        </section>
        <section class="card an-card">
            <div class="card__head"><h3>What people search for</h3></div>
            <x-chart.bars :rows="$searches->map(fn ($s) => ['label' => '“'.$s->term.'”', 'value' => $s->n, 'note' => $s->people.' '.\Illuminate\Support\Str::plural('person', $s->people), 'url' => route('products.index', ['q' => $s->term])])" empty="No searches in this period." />
        </section>
    </div>

    <div class="an-grid">
        <section class="card an-card">
            <div class="card__head"><h3>Enquiries by state</h3><span class="muted">from the address in the form</span></div>
            <x-chart.bars :rows="$locations['states']->map(fn ($s) => ['label' => $s->place, 'value' => $s->n])" empty="No enquiries in this period." />
            @if ($productsByState->isNotEmpty())
                <h4 class="card__subtitle">Products asked about, by state</h4>
                <table class="table table--compact">
                    <thead><tr><th>State</th><th>Product</th><th class="num">Enquiries</th><th class="num">Qty</th></tr></thead>
                    <tbody>@foreach ($productsByState as $r)<tr><td>{{ $r->place }}</td><td>{{ $r->product }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ (int) $r->qty }}</td></tr>@endforeach</tbody>
                </table>
            @endif
            @if ($locations['cities']->isNotEmpty())
                <h4 class="card__subtitle">Top cities</h4>
                <table class="table table--compact">
                    <tbody>@foreach ($locations['cities'] as $c)<tr><td>{{ $c->place }}</td><td class="muted">{{ $c->state }}</td><td class="num">{{ $c->n }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        </section>
        <section class="card an-card">
            <div class="card__head"><h3>Enquiry types</h3></div>
            <x-chart.bars :rows="$leadTypes->map(fn ($t) => ['label' => \App\Models\Lead::TYPES[$t->type] ?? $t->type, 'value' => $t->n])" empty="No enquiries in this period." />

            <h4 class="card__subtitle">Visitors</h4>
            <div class="mini-kpis">
                <div><span class="muted">New</span><strong>{{ number_format($audience['new']) }}</strong></div>
                <div><span class="muted">Returning</span><strong>{{ number_format($audience['returning']) }}</strong></div>
                @foreach ($audience['devices'] as $d)
                    <div><span class="muted">{{ ucfirst($d->name) }} visits</span><strong>{{ number_format($d->n) }}</strong></div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card card--flush an-card">
        <div class="card__head card__head--pad"><h3>Tracked links by channel</h3><span class="muted">links sent in this period</span></div>
        <table class="table">
            <thead><tr><th>Channel</th><th class="num">Sent</th><th class="num">Opened</th><th class="num">Open rate</th><th class="num">Enquired after opening</th></tr></thead>
            <tbody>
                @forelse ($links as $l)
                    <tr><td data-label="Channel">{{ $l['channel'] }}</td><td class="num" data-label="Sent">{{ $l['sent'] }}</td><td class="num" data-label="Opened">{{ $l['opened'] }}</td><td class="num" data-label="Open rate">{{ $l['open_rate'] }}%</td><td class="num" data-label="Enquired">{{ $l['enquired'] }}</td></tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No tracked links sent in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="an-grid">
        <section class="card card--flush an-card">
            <div class="card__head card__head--pad"><h3>🔥 Hot right now</h3><span class="muted">customers active on the site in the last 7 days</span></div>
            <table class="table">
                <tbody>
                    @forelse ($hot as $h)
                        <tr>
                            <td data-label="Customer"><a href="{{ route('admin.customers.show', $h['customer']) }}"><strong>{{ $h['customer']->name }}</strong></a><small class="muted block">{{ $h['customer']->phone }}</small></td>
                            <td data-label="Activity">{{ $h['visits'] }} {{ \Illuminate\Support\Str::plural('visit', $h['visits']) }} · last {{ $h['last_at']->diffForHumans() }}</td>
                            <td data-label="Score" class="num"><span class="pill pill--st-new">score {{ $h['score'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="empty-row">No known customers on the site this week.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section class="card card--flush an-card">
            <div class="card__head card__head--pad"><h3>Gone quiet</h3><span class="muted">open enquiries, no activity for 14+ days — send them a link</span></div>
            <table class="table">
                <tbody>
                    @forelse ($silent as $c)
                        <tr>
                            <td data-label="Customer"><a href="{{ route('admin.customers.show', $c) }}"><strong>{{ $c->name }}</strong></a><small class="muted block">{{ $c->phone }}</small></td>
                            <td data-label="Last enquiry">last enquiry {{ $c->last_lead_at?->diffForHumans() }}</td>
                            <td class="table__actions"><a href="{{ route('admin.customers.show', $c) }}#link" class="btn btn--outline btn--sm"><x-icon name="link" :size="14" /> Send link</a></td>
                        </tr>
                    @empty
                        <tr><td class="empty-row">Nobody has gone quiet — nice.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    {{-- Shared tooltip for bars and chart columns (text only, never HTML) --}}
    <div class="viz-tip" role="tooltip" hidden><strong></strong><span></span></div>
    <script>
        (function () {
            var tip = document.querySelector('.viz-tip');
            var show = function (el, x, y) {
                tip.querySelector('strong').textContent = el.getAttribute('data-tip');
                tip.querySelector('span').textContent = el.getAttribute('data-tip-label');
                tip.hidden = false;
                var r = tip.getBoundingClientRect();
                tip.style.left = Math.min(window.innerWidth - r.width - 8, Math.max(8, x - r.width / 2)) + 'px';
                tip.style.top = Math.max(8, y - r.height - 12) + 'px';
            };
            document.querySelectorAll('[data-tip]').forEach(function (el) {
                el.addEventListener('pointermove', function (e) { show(el, e.clientX, e.clientY); });
                el.addEventListener('pointerleave', function () { tip.hidden = true; });
                el.addEventListener('focus', function () { var r = el.getBoundingClientRect(); show(el, r.left + r.width / 2, r.top); });
                el.addEventListener('blur', function () { tip.hidden = true; });
            });
        })();
    </script>
@endsection
