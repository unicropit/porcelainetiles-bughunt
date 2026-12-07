@extends('layouts.admin')

@section('title', $customer->displayName())

@section('content')
    <p class="back"><a href="{{ route('admin.customers.index') }}">← All customers</a></p>

    <div class="lead-head card">
        <div>
            <div class="lead-head__tags">
                <span class="pill">Customer since {{ $customer->created_at->format('d M Y') }}</span>
                <span class="muted">{{ $customer->leads_count }} {{ \Illuminate\Support\Str::plural('enquiry', $customer->leads_count) }}</span>
                <span class="temp temp--{{ $customer->temperature() }}" title="Lead score (last 30 days)">{{ $customer->score }}</span><span class="muted">{{ ucfirst($customer->temperature()) }} lead</span>
            </div>
            <h2 class="lead-head__name">{{ $customer->displayName() }}@if ($customer->company) <span class="muted">· {{ $customer->company }}</span>@endif</h2>
        </div>
        <div class="lead-head__actions">
            @if ($customer->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $customer->phone) }}" class="btn btn--outline"><x-icon name="phone" :size="16" /> Call</a>@endif
            @if ($customer->phone_key)<a href="https://wa.me/{{ strlen($customer->phone_key) === 10 ? '91'.$customer->phone_key : $customer->phone_key }}" target="_blank" rel="noopener" class="btn btn--wa"><x-icon name="whatsapp" :size="16" /> WhatsApp</a>@endif
            @if ($customer->email)<a href="mailto:{{ $customer->email }}" class="btn btn--outline"><x-icon name="mail" :size="16" /> Email</a>@endif
            @if (auth()->user()->canWorkLeads())
                <form method="post" action="{{ route('admin.customers.link', $customer) }}">@csrf<button class="btn btn--outline" type="submit" title="{{ $customer->email ? 'Emails a 24-hour link to their dashboard' : 'Creates a 24-hour link to send on WhatsApp' }}"><x-icon name="link" :size="16" /> {{ $customer->email ? 'Send sign-in link' : 'Create sign-in link' }}</button></form>
            @endif
        </div>
    </div>

    @if (session('sign_in_link'))
        <div class="card sign-link">
            <label for="sign-link"><strong>Sign-in link</strong> <small class="muted">(valid 24 hours)</small></label>
            <input id="sign-link" type="text" value="{{ session('sign_in_link') }}" readonly onclick="this.select()">
            @if ($customer->phone_key)<a class="btn btn--wa btn--sm" target="_blank" rel="noopener" href="https://wa.me/{{ strlen($customer->phone_key) === 10 ? '91'.$customer->phone_key : $customer->phone_key }}?text={{ rawurlencode('Here is the link to your account: '.session('sign_in_link')) }}"><x-icon name="whatsapp" :size="14" /> Send on WhatsApp</a>@endif
        </div>
    @endif

    @include('admin.partials.journey-stats', ['stats' => $stats])

    @php
        $peak = max(1, collect($activity)->max(fn ($d) => $d['views'] + $d['actions']));
    @endphp
    <section class="card">
        <div class="card__head"><h3>Activity, last 30 days</h3><span class="muted"><span class="legend legend--views"></span> pages viewed · <span class="legend legend--actions"></span> actions (inquiry, WhatsApp, call…)</span></div>
        <div class="daychart" role="img" aria-label="Daily activity for the last 30 days">
            @foreach ($activity as $day)
                <div class="daychart__col" title="{{ $day['label'] }}: {{ $day['views'] }} views, {{ $day['actions'] }} actions">
                    <span class="daychart__bar daychart__bar--actions" style="height: {{ round($day['actions'] / $peak * 100) }}%"></span>
                    <span class="daychart__bar" style="height: {{ round($day['views'] / $peak * 100) }}%"></span>
                </div>
            @endforeach
        </div>
        <div class="daychart__axis"><span>{{ $activity[0]['label'] ?? '' }}</span><span>Today</span></div>
    </section>

    <div class="lead-grid">
        <div class="lead-grid__main">
            <section class="card card--flush">
                <div class="card__head card__head--pad"><h3>Enquiries</h3></div>
                <table class="table">
                    <thead><tr><th>Lead</th><th>Type</th><th>Products</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        @foreach ($customer->leads as $lead)
                            <tr>
                                <td data-label="Lead"><a href="{{ route('admin.leads.show', $lead) }}" class="ref">{{ $lead->reference }}</a></td>
                                <td data-label="Type">{{ $lead->typeLabel() }}</td>
                                <td data-label="Products">{{ $lead->items->pluck('product_name')->implode(', ') ?: '—' }}</td>
                                <td data-label="Status"><span class="pill pill--st-{{ $lead->status }}">{{ $lead->statusLabel() }}</span></td>
                                <td data-label="Date">{{ $lead->created_at->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="card">
                <div class="card__head"><h3>Website journey</h3><span class="muted">every visit, newest first</span></div>
                @include('admin.partials.journey', ['visits' => $visits, 'emptyNote' => 'they may have enquired from a browser that declined cookies, or before tracking was switched on'])
            </section>
        </div>

        <aside class="lead-grid__side">
            <section class="card" id="link">
                <h3 class="card__title">Send a tracked link</h3>
                <p class="field__hint">Opening it links their phone to this profile and alerts you.</p>
                @include('admin.partials.link-form', ['customer' => $customer, 'lead' => null])
                <h4 class="card__subtitle">Links sent</h4>
                @include('admin.partials.link-list', ['links' => $links])
            </section>

            <section class="card">
                <h3 class="card__title">Account</h3>
                <dl class="facts">
                    <dt>Dashboard</dt><dd>{{ $customer->verified_at ? 'Verified '.$customer->verified_at->format('d M Y') : 'Not signed in yet' }}</dd>
                    <dt>Profile</dt><dd>{{ $customer->completion() }}% complete</dd>
                    <dt>Offers</dt><dd>{{ $customer->subscribed_at && ! $customer->unsubscribed_at ? 'Subscribed' : ($customer->unsubscribed_at ? 'Unsubscribed '.$customer->unsubscribed_at->format('d M Y') : 'Not subscribed') }}</dd>
                </dl>
                @if ($tickets->isNotEmpty())
                    <h4 class="card__subtitle">Support tickets</h4>
                    <ul class="interest">
                        @foreach ($tickets as $ticket)
                            <li><a href="{{ route('admin.tickets.show', $ticket) }}" class="ref">{{ $ticket->reference }}</a> <span>{{ \Illuminate\Support\Str::limit($ticket->subject, 40) }}</span><small class="muted">{{ $ticket->statusLabel() }}</small></li>
                        @endforeach
                    </ul>
                @endif
                @if ($notifications->isNotEmpty())
                    <h4 class="card__subtitle">Messages sent</h4>
                    <ul class="notif-log">
                        @foreach ($notifications as $n)
                            <li class="notif-log__{{ $n->status }}"><span>{{ ucfirst($n->channel) }} · {{ \Illuminate\Support\Str::limit($n->subject, 50) }}</span><small class="muted">{{ $n->created_at?->format('d M, h:i A') }} · {{ $n->status }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card">
                <h3 class="card__title">Details</h3>
                <dl class="facts">
                    @foreach (['Phone' => $customer->phone, 'Email' => $customer->email, 'Company' => $customer->company, 'GSTIN' => $customer->gst_number, 'City' => $customer->city, 'State' => $customer->state, 'Pincode' => $customer->pincode] as $label => $value)
                        @if ($value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endif
                    @endforeach
                </dl>
            </section>

            <section class="card">
                <h3 class="card__title">Most engaged products</h3>
                @include('admin.partials.interests', ['interests' => $engagement])
            </section>

            <section class="card">
                <h3 class="card__title">Requested in enquiries</h3>
                @if ($interests->isEmpty())
                    <p class="muted">No products requested yet.</p>
                @else
                    <ul class="interest">
                        @foreach ($interests as $interest)
                            <li><span>{{ $interest['name'] }}</span><small class="muted">{{ $interest['times'] }}× · qty {{ $interest['qty'] }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>
@endsection
