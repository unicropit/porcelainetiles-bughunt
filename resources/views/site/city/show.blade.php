@extends('layouts.site')

@php
    $siteName = $settings->get('site_name');
    $h1 = \App\Support\CityPages::fill($template->h1 ?: '{keyword} Supplier in {city}', $vars);
    $wa = $settings->pageWhatsappUrl('whatsapp_city_message', ['city' => $city->name, 'state' => $city->state, 'category' => $template->keyword]);
    $tel = $city->phone ? 'tel:'.preg_replace('/[^\d+]/', '', $city->phone) : $settings->telUrl();
    $url = $city->pageUrl($template);
    $graph = [
        array_filter([
            '@type' => 'Service',
            'name' => $h1,
            'serviceType' => $template->keyword.' supply',
            'provider' => \App\Support\Seo::localBusiness(array_filter(['telephone' => $city->phone ?: $settings->get('phone_primary')])),
            'areaServed' => array_values(array_filter([
                array_filter(['@type' => 'City', 'name' => $city->name, 'containedInPlace' => $city->state ? ['@type' => 'State', 'name' => $city->state] : null]),
                ...$nearby->map(fn ($n) => ['@type' => 'City', 'name' => $n->name])->all(),
            ])),
            'url' => $url,
        ]),
        \App\Support\Seo::breadcrumbs([['Home', route('home')], ['Cities', route('cities.index')], [$template->keyword, $template->hubUrl()], [$city->name, null]]),
    ];
    if ($faqs) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
    }
@endphp

@section('title', $template->meta_title ? \App\Support\CityPages::fill($template->meta_title, $vars) : \App\Support\Seo::template('city', 'title', $vars))
@section('description', $template->meta_description ? \App\Support\CityPages::fill($template->meta_description, $vars) : \App\Support\Seo::template('city', 'description', $vars))
@section('no_lead_banner', '1')
@if ($city->noindex) @section('noindex', 'noindex, follow') @endif
@if ($shareImg = $city->imageUrl() ?? ($template->category->image ? \App\Models\Product::assetUrl($template->category->image) : null)) @section('og_image', $shareImg) @endif

@push('head')
    {!! \App\Support\Seo::script($graph) !!}
@endpush

@section('content')
    <section class="page-hero page-hero--city">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
                <a href="{{ route('cities.index') }}">Cities</a><x-icon name="chevron-right" :size="14" />
                <a href="{{ $template->hubUrl() }}">{{ $template->keyword }}</a><x-icon name="chevron-right" :size="14" />
                <span aria-current="page">{{ $city->name }}</span>
            </nav>
            <h1 class="page-hero__title">{{ $h1 }}</h1>
            @if ($intro)<p class="page-hero__lead">{{ $intro }}</p>@endif
            <ul class="city-facts">
                <li><x-icon name="truck" :size="18" /> Delivery to {{ $city->name }}: {{ $city->delivery_time ?: '3–7 days after dispatch' }}</li>
                <li><x-icon name="grid" :size="18" /> {{ $template->category->name }} direct from the Morbi factory</li>
                @if ($city->areas)<li><x-icon name="map-pin" :size="18" /> Also serving {{ \Illuminate\Support\Str::limit($city->areas, 90) }}</li>@endif
            </ul>
            <div class="hero__actions">
                <a href="{{ route('contact') }}" class="btn btn--light" data-inquiry="" data-category="{{ $template->category_id }}" data-context="City page: {{ $template->keyword }} in {{ $city->name }}" data-track="inquiry_click">Get prices for {{ $city->name }}</a>
                @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> WhatsApp</a>@endif
                @if ($tel)<a href="{{ $tel }}" class="btn btn--ghost" data-track="call_click"><x-icon name="phone" :size="18" /> Call</a>@endif
            </div>
        </div>
    </section>

    @if ($products->isNotEmpty())
        <section class="section section--white">
            <div class="wrap">
                <div class="section__head">
                    <div><span class="kicker">{{ $template->category->name }}</span><h2 class="section__title">{{ $template->keyword }} designs available in {{ $city->name }}</h2></div>
                    <a href="{{ $template->category->url() }}" class="link-arrow">All {{ $template->category->name }} <x-icon name="arrow-right" :size="16" /></a>
                </div>
                <div class="product-grid">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="wrap city-layout">
            <div class="prose city-body">{!! $body !!}</div>
            <aside class="city-form card-lite" id="city-inquiry">
                <h2 class="city-form__title">Inquiry for {{ $city->name }}</h2>
                <p class="muted">Tell us the design, size and quantity — we reply with a delivered price for {{ $city->name }}.</p>
                <form method="post" action="{{ route('lead.enquiry') }}" class="form" data-ajax-form="city" data-lead-form="city" novalidate>
                    @csrf
                    <x-form-guard />
                    <input type="hidden" name="type" value="bulk">
                    <input type="hidden" name="city" value="{{ $city->name }}">
                    <input type="hidden" name="state" value="{{ $city->state }}">
                    <input type="hidden" name="page_url" value="{{ $url }}">
                    <x-contact-field id="city-contact" />
                    <div class="f">
                        <label for="city-message">What do you need? <em>(optional)</em></label>
                        <textarea id="city-message" name="message" rows="3" maxlength="3000" placeholder="{{ $template->keyword }}, size, about how many sq ft…">{{ $template->keyword }} for a project in {{ $city->name }}.</textarea>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Send inquiry</button>
                    <p class="form-done" data-form-done hidden role="status"></p>
                </form>
            </aside>
        </div>
    </section>

    @if ($faqs)
        <section class="section section--white">
            <div class="wrap">
                <h2 class="section__title">{{ $template->keyword }} in {{ $city->name }}: questions buyers ask</h2>
                <div class="faq-list">
                    @foreach ($faqs as $faq)
                        <details class="faq"><summary>{{ $faq['q'] }}</summary><p>{{ $faq['a'] }}</p></details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="wrap city-links">
            @if ($nearby->isNotEmpty())
                <div>
                    <h2 class="city-links__title">{{ $template->keyword }} near {{ $city->name }}</h2>
                    <p class="chips">@foreach ($nearby as $n)<a href="{{ $n->pageUrl($template) }}" class="chip chip--line">{{ $n->name }}</a>@endforeach</p>
                </div>
            @endif
            @if ($others->isNotEmpty())
                <div>
                    <h2 class="city-links__title">Other tiles in {{ $city->name }}</h2>
                    <p class="chips">@foreach ($others as $o)<a href="{{ $city->pageUrl($o) }}" class="chip chip--line">{{ $o->keyword }}</a>@endforeach</p>
                </div>
            @endif
        </div>
    </section>
@endsection
