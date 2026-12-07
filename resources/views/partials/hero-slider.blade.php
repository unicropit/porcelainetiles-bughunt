{{-- Hero / campaign banner (requirements 3): slides from Admin → Banners, chosen by the matching campaign.
     First slide loads eagerly (LCP); the others lazy-load. Auto-rotates, swipe on phones, arrows + dots on desktop. --}}
@php($wa = $settings->whatsappUrl())
<section class="hero hero--slider" aria-roledescription="carousel" aria-label="Highlights" data-slider data-interval="6500">
    <div class="hero__track" data-slider-track>
        @foreach ($banners as $i => $banner)
            @php($products = $banner->products()->take(2))
            @php($video = $banner->videoEmbed())
            <article class="hslide hslide--{{ $banner->theme ?: 'dark' }}" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ $banners->count() }}" data-slide>
                <div class="wrap hslide__inner">
                    <div class="hslide__copy">
                        @if ($banner->eyebrow)<span class="eyebrow">{{ $banner->eyebrow }}</span>@endif
                        @if ($banner->offer)<p class="hslide__offer"><x-icon name="spark" :size="16" /> {{ $banner->offer }}</p>@endif
                        @if ($i === 0)<h1 class="hero__title">{{ $banner->headline }}</h1>@else<h2 class="hero__title">{{ $banner->headline }}</h2>@endif
                        @if ($banner->text)<p class="hero__lead">{{ $banner->text }}</p>@endif
                        <div class="hero__actions">
                            @if ($banner->cta_label && $banner->cta_url)<a class="btn btn--light" href="{{ $banner->cta_url }}" data-track="banner_click" @if ($banner->campaign_id) data-campaign="{{ $banner->campaign_id }}" @endif>{{ $banner->cta_label }} <x-icon name="arrow-right" :size="18" /></a>@endif
                            @if ($banner->cta2_label && $banner->cta2_url)
                                <a class="btn btn--ghost" href="{{ $banner->cta2_url }}" data-track="banner_click" @if ($banner->campaign_id) data-campaign="{{ $banner->campaign_id }}" @endif>{{ $banner->cta2_label }}</a>
                            @elseif ($i === 0 && $wa)
                                <a class="btn btn--ghost" href="{{ $wa }}" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> Chat on WhatsApp</a>
                            @endif
                        </div>
                        @if ($products->isNotEmpty())
                            <div class="hslide__products">
                                @foreach ($products as $product)
                                    <a href="{{ $product->url() }}" class="hslide__product" data-track="banner_click" @if ($banner->campaign_id) data-campaign="{{ $banner->campaign_id }}" @endif>
                                        <x-product-image :product="$product" />
                                        <span><strong>{{ $product->name }}</strong><small>{{ $product->variants->first()?->label }}</small></span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="hslide__visual">
                        @if ($video && $video['type'] === 'iframe')
                            <iframe src="{{ $video['src'] }}" title="{{ $banner->headline }}" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
                        @elseif ($video)
                            <video src="{{ $video['src'] }}" muted loop playsinline controls preload="none"></video>
                        @elseif ($banner->image_desktop)
                            <a href="{{ $banner->cta_url ?: route('products.index') }}" tabindex="-1" aria-hidden="true" data-track="banner_click" @if ($banner->campaign_id) data-campaign="{{ $banner->campaign_id }}" @endif>
                                <picture>
                                    @if ($banner->image_mobile)<source media="(max-width: 700px)" srcset="{{ asset($banner->image_mobile) }}">@endif
                                    <img src="{{ asset($banner->image_desktop) }}" alt="{{ $banner->image_alt ?: $banner->headline }}" width="720" height="560" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                                </picture>
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
    @if ($banners->count() > 1)
        <div class="wrap hero__nav">
            <button type="button" class="hero__arrow" data-slider-prev aria-label="Previous slide"><x-icon name="chevron-right" :size="20" class="flip" /></button>
            <div class="hero__dots" role="tablist">@foreach ($banners as $i => $b)<button type="button" role="tab" aria-label="Slide {{ $i + 1 }}" data-slider-dot="{{ $i }}" class="{{ $i === 0 ? 'is-active' : '' }}"></button>@endforeach</div>
            <button type="button" class="hero__arrow" data-slider-next aria-label="Next slide"><x-icon name="chevron-right" :size="20" /></button>
        </div>
    @endif
</section>
