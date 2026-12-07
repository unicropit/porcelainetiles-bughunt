@extends('layouts.site')

@php
    $siteName = $settings->get('site_name');
    $gallery = $product->gallery();
    $wa = $settings->productWhatsappUrl($product);
    $tel = $settings->telUrl();
    $crops = $product->cropList();
    $s = \App\Support\ProductSections::for($product);
    $heroStats = $s->stats('hero_stat', 3);
    $lead = $s->get('hero_description');
    $tabs = array_filter([
        'overview' => $product->description || $product->short_description ? 'Overview' : null,
        'specs' => $product->composition ? 'Specifications' : null,
        'usage' => $product->dosage || $crops ? 'Installation & care' : null,
        'faqs' => $product->faqList() ? 'FAQs' : null,
    ]);
    $trust = array_values(array_filter(array_map('trim', explode(',', (string) $settings->get('trust_badges')))));
    $nav = array_filter([
        'overview' => 'Overview',
        'how-it-works' => ($s->get('ingredient_desc') || $s->items('step', 5)) ? 'How it works' : null,
        'in-the-field' => $s->items('ug_step', 5) ? 'In the field' : null,
        'benefits' => $s->items('kb_card', 6) ? 'Benefits' : null,
        'usage' => ($s->items('ud_step', 4) || $s->get('ud_dosage_value')) ? 'Installation' : null,
        'details' => $tabs ? 'Product details' : null,
        'downloads' => ($s->downloads() || $product->documents->isNotEmpty()) ? 'Downloads' : null,
        'ask-price' => 'Get price',
    ]);

    $jsonLd = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'alternateName' => $product->brand_name,
            'description' => $product->summary(300),
            'image' => array_column($gallery, 'url') ?: null,
            'sku' => $product->sku,
            'category' => $product->category->name,
            'url' => $product->url(),
            'brand' => ['@type' => 'Brand', 'name' => $siteName],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Products', 'item' => route('products.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $product->category->name, 'item' => $product->category->url()],
                ['@type' => 'ListItem', 'position' => 4, 'name' => $product->name],
            ],
        ],
    ];
    if ($product->faqList()) {
        $jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $product->faqList()),
        ];
    }
@endphp

@section('title', $product->meta_title ?: \App\Support\Seo::template('product', 'title', ['name' => $product->name, 'category' => $product->category->name, 'size' => $product->variants->first()?->label, 'finish' => $product->formLabel()]))
@section('description', $product->meta_description ?: \App\Support\Seo::template('product', 'description', ['name' => $product->name, 'category' => $product->category->name, 'size' => $product->variants->first()?->label, 'finish' => $product->formLabel(), 'summary' => $product->summary(130)]))
@if ($product->noindex) @section('noindex', 'noindex, follow') @endif
@if (\App\Support\SeoFields::canonical($product)) @section('canonical', \App\Support\SeoFields::canonical($product)) @endif
@if ($shareImg = \App\Support\SeoFields::ogImage($product) ?? ($gallery[0]['url'] ?? null)) @section('og_image', $shareImg) @endif
@section('og_type', 'product')

@push('head')
    @foreach ($jsonLd as $block)
        <script type="application/ld+json">{!! json_encode(array_filter($block), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach
@endpush

@section('content')
    <div class="wrap">
        <nav class="crumbs crumbs--dark" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
            <a href="{{ route('products.index') }}">Products</a><x-icon name="chevron-right" :size="14" />
            <a href="{{ $product->category->url() }}">{{ $product->category->name }}</a><x-icon name="chevron-right" :size="14" />
            <span aria-current="page">{{ $product->name }}</span>
        </nav>
    </div>

    @php
        $video = $product->videoEmbed();
        $sizes = $product->variants;
    @endphp
    <section class="pdp" id="overview" data-product="{{ $product->id }}">
        <div class="wrap pdp__grid">
            {{-- Desktop: gallery stays on screen while the details scroll. Phones: swipe left/right (requirements 17.2). --}}
            <div class="pdp__gallery" data-gallery>
                <div class="pdp__stage">
                    @if ($s->get('hero_badge_right'))<span class="pdp__float pdp__float--right"><x-icon name="check" :size="14" /> {{ $s->get('hero_badge_right') }}</span>@endif
                    @if ($s->get('hero_badge_left'))<span class="pdp__float pdp__float--left"><x-icon name="layers" :size="14" /> {{ $s->get('hero_badge_left') }}</span>@endif
                    <div class="pdp__slides" data-gallery-track tabindex="0" aria-label="Product images, swipe for more">
                        @forelse ($gallery as $i => $image)
                            <figure class="pdp__slide" data-slide="{{ $i }}">
                                <button type="button" class="pdp__zoom" data-zoom="{{ $image['url'] }}" data-alt="{{ $image['alt'] }}" aria-label="Zoom image {{ $i + 1 }}" data-track="image_click" data-product="{{ $product->id }}">
                                    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}{{ $i ? ' – view '.($i + 1) : '' }}" class="pimg" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" width="800" height="800">
                                </button>
                            </figure>
                        @empty
                            <figure class="pdp__slide"><x-product-image :product="$product" eager /></figure>
                        @endforelse
                        @if ($video)
                            <figure class="pdp__slide pdp__slide--video" data-slide="{{ count($gallery) }}">
                                @if ($video['type'] === 'iframe')
                                    <iframe src="{{ $video['src'] }}" title="{{ $product->name }} video" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                @else
                                    <video src="{{ $video['src'] }}" controls preload="metadata" playsinline></video>
                                @endif
                            </figure>
                        @endif
                    </div>
                </div>
                @php($count = max(1, count($gallery)) + ($video ? 1 : 0))
                @if ($count > 1)
                    <div class="pdp__thumbs" role="tablist" aria-label="Choose image">
                        @foreach ($gallery as $i => $image)
                            <button type="button" class="pdp__thumb {{ $i === 0 ? 'is-active' : '' }}" data-goto="{{ $i }}" aria-label="Show image {{ $i + 1 }}"><img src="{{ $image['url'] }}" alt="" loading="lazy"></button>
                        @endforeach
                        @if ($video)<button type="button" class="pdp__thumb pdp__thumb--video" data-goto="{{ count($gallery) }}" aria-label="Play video"><x-icon name="arrow-right" :size="18" /> Video</button>@endif
                    </div>
                    <div class="pdp__dots" aria-hidden="true">@for ($i = 0; $i < $count; $i++)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endfor</div>
                @endif
            </div>

            <div class="pdp__info">
                @if ($s->get('hero_badge'))
                    <a href="{{ $product->category->url() }}" class="pdp__badge"><span class="pdp__dot" aria-hidden="true"></span>{{ $s->get('hero_badge') }}</a>
                @else
                    <a href="{{ $product->category->url() }}" class="pdp__cat">{{ $product->category->name }}</a>
                @endif
                <h1 class="pdp__title">{{ $product->name }}@if ($s->get('hero_subtitle') && \Illuminate\Support\Str::lower($s->get('hero_subtitle')) !== \Illuminate\Support\Str::lower($product->name))<span class="pdp__subtitle">{{ $s->get('hero_subtitle') }}</span>@endif</h1>
                <div class="pdp__meta">
                    @if ($product->formLabel())<span class="chip">{{ $product->formLabel() }}</span>@endif
                    @if ($product->sku)<span class="pdp__sku">Code: {{ $product->sku }}</span>@endif
                </div>

                @if ($lead)
                    <p class="pdp__lead">{{ $lead }}</p>
                @elseif ($product->short_description)
                    <p class="pdp__lead">{{ $product->short_description }}</p>
                @endif

                @if ($heroStats)
                    <dl class="pdp__stats">
                        @foreach ($heroStats as $stat)
                            <div><dd>{{ $stat['value'] }}</dd><dt>{{ $stat['label'] }}</dt></div>
                        @endforeach
                    </dl>
                @endif

                {{-- B2B: no cart and no quantity — a direct Inquiry button (requirements 17.4). Quantity is asked in the inquiry. --}}
                <div class="pdp__buy" id="pdp-buy">
                    <div class="pdp__price" data-track="price_click" data-product="{{ $product->id }}">
                        <strong>{{ $product->priceNote() }}</strong>
                        <span>Dealer, project and container rates shared with your quote.@if ($product->moq) MOQ {{ $product->moq }}.@endif</span>
                    </div>

                    @if ($sizes->isNotEmpty())
                        <fieldset class="pdp__packs" data-sizes="{{ $product->id }}"
                                  data-wa-number="{{ preg_replace('/\D+/', '', (string) $settings->get('whatsapp_number')) }}"
                                  data-wa-template="{{ $settings->productWhatsappTemplate($product) }}">
                            <legend>Available sizes</legend>
                            <div class="packs">
                                @foreach ($sizes as $i => $variant)
                                    <label class="pack">
                                        <input type="radio" name="size" value="{{ $variant->label }}" @checked($i === 0)>
                                        <span>{{ $variant->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @else
                        <p class="pdp__note"><x-icon name="grid" :size="16" /> Other sizes, finishes and thicknesses available on request.</p>
                    @endif

                    <div class="pdp__actions">
                        <a href="{{ route('contact', ['product' => $product->slug, 'type' => 'product']) }}#enquiry" class="btn btn--primary" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-size="{{ $sizes->first()?->label }}" data-track="inquiry_click" data-product="{{ $product->id }}">
                            <x-icon name="mail" :size="18" /> Send inquiry
                        </a>
                        @if ($wa)
                            <a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-wa-link data-track="whatsapp_click" data-product="{{ $product->id }}">
                                <x-icon name="whatsapp" :size="18" /> WhatsApp
                            </a>
                        @endif
                        @if ($tel)
                            <a href="{{ $tel }}" class="btn btn--outline btn--icon" aria-label="Call us" data-track="call_click" data-product="{{ $product->id }}"><x-icon name="phone" :size="18" /></a>
                        @endif
                    </div>
                    @if ($product->variants->pluck('label')->intersect(array_keys(config('tiles.boxes')))->isNotEmpty())
                        <a href="#calculator" class="pdp__calc-link"><x-icon name="grid" :size="16" /> How many boxes do I need? Use the calculator</a>
                    @endif
                </div>

                <ul class="pdp__trust">
                    <li><x-icon name="building" :size="18" /> Direct from our Morbi factory</li>
                    <li><x-icon name="shield" :size="18" /> Samples &amp; test reports on request</li>
                    <li><x-icon name="truck" :size="18" /> Truck loads across India, containers worldwide</li>
                </ul>
            </div>
        </div>
    </section>

    <dialog class="zoom" id="zoom" aria-label="Zoomed image">
        <button type="button" class="modal__x" data-dialog-close aria-label="Close"><x-icon name="x" :size="22" /></button>
        <img src="" alt="" data-zoom-img>
    </dialog>

    @if (count($nav) > 3)
        <nav class="pnav" aria-label="On this page" data-pnav>
            <div class="wrap pnav__inner">
                @foreach ($nav as $id => $label)
                    <a href="#{{ $id }}" class="pnav__link {{ $loop->first ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
        </nav>
    @endif

    @include('site.product.sections')

    <section class="section section--tight" id="details">
        <div class="wrap">
            @if ($tabs)
                @if ($s->has())<h2 class="psec__title psec__title--sm">Product details</h2>@endif
                <div class="ptabs" data-tabs>
                    <div class="ptabs__list" role="tablist">
                        @foreach ($tabs as $key => $label)
                            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="ptabs__tab" @unless ($loop->first) tabindex="-1" @endunless>{{ $label }}</button>
                        @endforeach
                    </div>

                    @isset($tabs['overview'])
                        <div class="ptabs__panel prose prose--flat" role="tabpanel" id="panel-overview" aria-labelledby="tab-overview">
                            {{-- Admin-authored HTML --}}
                            {!! $product->description ?: '<p>'.e($product->short_description).'</p>' !!}
                        </div>
                    @endisset
                    @isset($tabs['specs'])
                        <div class="ptabs__panel prose prose--flat" role="tabpanel" id="panel-specs" aria-labelledby="tab-specs" hidden>{!! \App\Support\RichText::render($product->composition) !!}</div>
                    @endisset
                    @isset($tabs['usage'])
                        <div class="ptabs__panel prose prose--flat" role="tabpanel" id="panel-usage" aria-labelledby="tab-usage" hidden>
                            @if ($crops)
                                <h3>Recommended for</h3>
                                <div class="crop-list">@foreach ($crops as $crop)<span class="chip chip--line">{{ $crop }}</span>@endforeach</div>
                            @endif
                            @if ($product->dosage)
                                <h3>Installation &amp; care</h3>
                                {!! \App\Support\RichText::render($product->dosage) !!}
                            @endif
                            <p class="muted"><em>Shade and calibre can vary between production batches — order the full quantity for one area at the same time.</em></p>
                        </div>
                    @endisset
                    @isset($tabs['faqs'])
                        <div class="ptabs__panel" role="tabpanel" id="panel-faqs" aria-labelledby="tab-faqs" hidden>
                            <div class="faqs">
                                @foreach ($product->faqList() as $faq)
                                    <details class="faq"><summary>{{ $faq['q'] }}</summary><p>{!! nl2br(e($faq['a'])) !!}</p></details>
                                @endforeach
                            </div>
                        </div>
                    @endisset
                </div>
            @endif

        </div>
    </section>

    @include('site.product.downloads')

    @if ($product->variants->pluck('label')->intersect(array_keys(config('tiles.boxes')))->isNotEmpty())
        <section class="section section--tight" id="calculator">
            <div class="wrap">
                <header class="psec__head">
                    <span class="psec__badge">Plan your order</span>
                    <h2 class="psec__title">How many boxes of {{ $product->name }} do you need?</h2>
                </header>
                @include('partials.tile-calculator', ['product' => $product, 'sendable' => false])
            </div>
        </section>
    @endif

    <section class="cta-band" id="ask-price">
        <div class="wrap cta-band__inner">
            <span class="psec__badge psec__badge--lime">Get started today</span>
            <h2>{{ $settings->get('product_cta_title') }}</h2>
            @if ($settings->get('product_cta_text'))<p>{{ $settings->get('product_cta_text') }}</p>@endif
            <div class="cta-band__btns">
                <a href="{{ route('contact', ['product' => $product->slug, 'type' => 'product']) }}#enquiry" class="btn btn--lime" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-track="inquiry_click" data-product="{{ $product->id }}">Get the best price</a>
                @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-wa-link data-track="whatsapp_click" data-product="{{ $product->id }}"><x-icon name="whatsapp" :size="18" /> WhatsApp</a>@endif
            </div>
            @if ($trust)
                <ul class="cta-band__trust">@foreach ($trust as $badge)<li><x-icon name="check" :size="16" /> {{ $badge }}</li>@endforeach</ul>
            @endif
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section section--white section--tight">
            <div class="wrap">
                <div class="section__head">
                    <div>
                        <span class="kicker">More from {{ $product->category->name }}</span>
                        <h2 class="section__title">Related products</h2>
                    </div>
                    <a href="{{ $product->category->url() }}" class="link-arrow">View all <x-icon name="arrow-right" :size="16" /></a>
                </div>
                <div class="product-grid product-grid--4">
                    @foreach ($related as $item)
                        @include('partials.product-card', ['product' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Sticky inquiry bar on phones, above the sticky footer (requirements 5.2–5.3) --}}
    <div class="pdp-bar">
        <a href="{{ route('contact', ['product' => $product->slug, 'type' => 'product']) }}#enquiry" class="btn btn--primary" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-size="{{ $sizes->first()?->label }}" data-track="inquiry_click" data-product="{{ $product->id }}"><x-icon name="mail" :size="18" /> Inquiry</a>
        @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-wa-link data-track="whatsapp_click" data-product="{{ $product->id }}"><x-icon name="whatsapp" :size="18" /> WhatsApp</a>@endif
    </div>
@endsection
