@extends('site.account.layout')

@section('title', 'Contact us — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Contact us</h1>
    <section class="acct-card">
        <dl class="acct-dl">
            @if ($settings->get('phone_primary'))<div><dt>Phone</dt><dd><a href="{{ $settings->telUrl() }}">{{ $settings->get('phone_primary') }}</a></dd></div>@endif
            @if ($settings->get('email_sales'))<div><dt>Email</dt><dd><a href="mailto:{{ $settings->get('email_sales') }}">{{ $settings->get('email_sales') }}</a></dd></div>@endif
            @if ($settings->get('address'))<div><dt>Address</dt><dd>{!! nl2br(e($settings->get('address'))) !!}</dd></div>@endif
            @if ($settings->get('business_hours'))<div><dt>Hours</dt><dd>{{ $settings->get('business_hours') }}</dd></div>@endif
        </dl>
        <div class="acct-btns">
            @if ($wa = $settings->whatsappUrl())<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> WhatsApp</a>@endif
            @if ($tel = $settings->telUrl())<a href="{{ $tel }}" class="btn btn--primary" data-track="call_click"><x-icon name="phone" :size="18" /> Call now</a>@endif
            <a href="{{ route('account.tickets') }}" class="btn btn--outline">Raise a ticket</a>
        </div>
    </section>
@endsection
