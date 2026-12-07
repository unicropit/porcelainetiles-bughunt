@extends('site.account.layout')

@section('title', 'My account — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Hello{{ $customer->name ? ', '.strtok($customer->name, ' ') : '' }}</h1>
    <div class="acct-stats">
        <a href="{{ route('account.inquiries') }}" class="acct-stat"><strong>{{ $inquiryCount }}</strong><span>Inquiries</span>@if ($unread)<em>{{ $unread }} new {{ \Illuminate\Support\Str::plural('reply', $unread) }}</em>@endif</a>
        <a href="{{ route('account.quotations') }}" class="acct-stat"><strong>{{ $quotes }}</strong><span>Quotations</span></a>
        <a href="{{ route('account.tickets') }}" class="acct-stat"><strong>{{ $openTickets }}</strong><span>Open tickets</span></a>
        <a href="{{ route('account.profile') }}" class="acct-stat"><strong>{{ $customer->completion() }}%</strong><span>Profile complete</span></a>
    </div>

    <section class="acct-card">
        <div class="acct-card__head"><h2>Recent inquiries</h2><a href="{{ route('account.inquiries') }}" class="link-arrow">All inquiries <x-icon name="arrow-right" :size="16" /></a></div>
        @forelse ($recent as $lead)
            @include('site.account.partials.inquiry-row', ['lead' => $lead])
        @empty
            <p class="muted">No inquiries yet. <a href="{{ route('account.products') }}" class="link-arrow">Browse tiles <x-icon name="arrow-right" :size="14" /></a></p>
        @endforelse
    </section>

    <div class="acct-quick">
        <a href="{{ route('account.calculator') }}" class="acct-quick__item"><x-icon name="layers" :size="22" /><span><strong>Tile calculator</strong><small>Area → tiles and boxes, with wastage</small></span></a>
        <a href="{{ route('account.tickets') }}" class="acct-quick__item"><x-icon name="mail" :size="22" /><span><strong>Raise a ticket</strong><small>Dispatch, breakage, samples, documents</small></span></a>
        <a href="{{ route('account.contact') }}" class="acct-quick__item"><x-icon name="phone" :size="22" /><span><strong>Talk to sales</strong><small>Call or WhatsApp our team</small></span></a>
    </div>
@endsection
