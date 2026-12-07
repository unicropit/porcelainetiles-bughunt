@php
    $siteName = $settings->get('site_name');
    // @section('title', ...) already escapes its value; decode once so {{ }} below doesn't show "&amp;".
    $pageTitle = \App\Support\Seo::title(html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5));
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $pageDescription = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES | ENT_HTML5) ?: $settings->get('meta_description');
    // Lead banner (requirements 2.3): on by default, never on excluded pages, gone once this visitor gave contact details.
    $hiddenFor = config('unicrop.lead_banner_hidden_routes', []);
    $showLeadBanner = $settings->get('lead_banner_enabled', '1') === '1'
        && ! \App\Support\CustomerSession::contactGiven(request())
        && ! request()->routeIs(...$hiddenFor)
        && ! (request()->routeIs('page') && in_array(request()->route('slug'), config('unicrop.lead_banner_hidden_pages', []), true))
        && trim($__env->yieldContent('no_lead_banner')) === '';
    $shareImage = trim($__env->yieldContent('og_image')) ?: ($settings->assetUrl('og_default_image') ?? $settings->assetUrl('logo'));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if (! $settings->get('allow_indexing'))
        <meta name="robots" content="noindex, nofollow">
    @elseif ($noindex = trim($__env->yieldContent('noindex')))
        <meta name="robots" content="{{ $noindex === '1' ? 'noindex, follow' : $noindex }}">
    @else
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    @endif
    @if ($settings->get('bing_site_verification'))<meta name="msvalidate.01" content="{{ $settings->get('bing_site_verification') }}">@endif
    <meta name="theme-color" content="#f2ede4">
    @include('partials.head-icons')

    <meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="en_IN">
    @if ($shareImage)<meta property="og:image" content="{{ $shareImage }}"><meta name="twitter:image" content="{{ $shareImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">

    @if ($settings->get('google_site_verification'))
        <meta name="google-site-verification" content="{{ $settings->get('google_site_verification') }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}?v={{ @filemtime(public_path('assets/css/site.css')) }}">
    {{-- "Stone & Brass" redesign: remove this line to go back to the old black-and-white look. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/theme-stone.css') }}?v={{ @filemtime(public_path('assets/css/theme-stone.css')) }}">

    @isset($trackRef)<meta name="ub-track" content="{{ $trackRef }}" data-endpoint="{{ route('track') }}">@endisset
    @stack('head')

    {!! \App\Support\Seo::script(\App\Support\Seo::siteGraph()) !!}
    @include('partials.tags-head')
</head>
<body class="@yield('body_class') {{ $showLeadBanner ? 'has-lead-banner' : '' }}">
    <a class="skip-link" href="#main">Skip to content</a>

    @include('partials.site-header')

    <main id="main">
        @yield('content')
    </main>

    @include('partials.site-footer')
    @include('partials.inquiry-modal')
    @if ($settings->get('show_business_inquiry', '1') === '1')
        @include('partials.business-inquiry')
    @endif
    @include('partials.mobile-footer')
    @include('partials.countries-data')

    {{-- Desktop only: on mobile the sticky footer carries WhatsApp (requirements 15.1). --}}
    @if ($wa = $settings->whatsappUrl())
        <a class="wa-float" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" data-track="whatsapp_click" data-wa-global>
            <x-icon name="whatsapp" :size="28" />
        </a>
    @endif

    @if ((($settings->get('tracking_enabled') && $settings->get('consent_banner')) || (\App\Support\TagManager::any() && \App\Support\TagManager::needsConsent())) && request()->cookie(\App\Support\Tracker::CONSENT_COOKIE) === null)
        <div class="consent" role="region" aria-label="Cookie notice" data-consent hidden>
            <p>{{ $settings->get('consent_text') }} <a href="{{ route('page', 'privacy-policy') }}">Privacy policy</a></p>
            <div class="consent__btns">
                <button type="button" class="btn btn--ghost-dark btn--sm" data-consent-choice="no">No thanks</button>
                <button type="button" class="btn btn--primary btn--sm" data-consent-choice="yes">OK</button>
            </div>
        </div>
    @endif

    <script src="{{ asset('assets/js/site.js') }}?v={{ @filemtime(public_path('assets/js/site.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
