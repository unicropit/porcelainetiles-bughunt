@extends('layouts.site')

@section('title', 'Thank you — '.$settings->get('site_name'))

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    @php($wa = $settings->whatsappUrl('Hello, my enquiry reference is '.$reference.'.'))
    <section class="section">
        <div class="wrap thanks">
            <span class="thanks__icon"><x-icon name="check" :size="40" /></span>
            <h1>{{ $type === 'callback' ? 'We\'ll call you back soon' : 'Thank you — we\'ve got your enquiry' }}</h1>
            <p class="thanks__ref">Your reference number <strong>{{ $reference }}</strong></p>
            <p class="thanks__msg">{{ $settings->get('thank_you_message') }}</p>
            <div class="hero__actions hero__actions--center">
                @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> Message us on WhatsApp</a>@endif
                <a href="{{ route('products.index') }}" class="btn btn--outline">Continue browsing</a>
            </div>
        </div>
    </section>
@endsection
