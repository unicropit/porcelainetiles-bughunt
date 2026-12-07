@extends('layouts.site')

@section('body_class', 'page-home')

@push('head')
    {!! \App\Support\Seo::script(\App\Support\Seo::localBusiness()) !!}
@endpush

@section('content')
    @php
        $wa = $settings->whatsappUrl();
        // No slides saved yet: one default banner from Settings → Home page.
        $banners = $banners->isNotEmpty() ? $banners : collect([new \App\Models\Banner([
            'eyebrow' => $settings->get('hero_eyebrow'), 'headline' => $settings->get('hero_title'), 'text' => $settings->get('hero_subtitle'),
            'cta_label' => 'Browse products', 'cta_url' => route('products.index'),
            'image_desktop' => 'assets/tiles/porcious/statuario-dallas-gold-room-1.webp', 'image_alt' => 'Statuario Dallas Gold porcelain tiles', 'theme' => 'dark',
        ])]);
    @endphp
    @include('partials.hero-slider', ['banners' => $banners])

    @php
        $designCount = $categories->sum('products_count');
        // Collection photos: the collection's own image if one is set in the admin, else a room photo from the catalogue.
        $collectionPhotos = [
            'polished-glazed-vitrified-tiles' => 'assets/tiles/porcious/clover-gold-room-1.webp',
            'glazed-vitrified-tiles' => 'assets/tiles/porcious/stucco-grey-room-1.webp',
            'porcelain-mosaic-tiles' => 'assets/tiles/porcious/hexagon-2-inch-mosaic-white-room-1.webp',
            'porcelain-slabs' => 'assets/tiles/porcious/statuario-dallas-silver-room-1.webp',
        ];
        // Size links use the exact variant labels saved in the catalogue ("600 × 1200" or "600 × 1200 mm"), so the filter matches.
        $sizeLabels = rescue(fn () => \App\Models\ProductVariant::query()
            ->whereIn('product_id', \App\Models\Product::visible()->select('products.id'))
            ->distinct()->pluck('label'), collect(), report: false);
        $sizeLinks = collect([
            ['600x1200', '600 × 1200 mm', '2 × 4 ft', 18, 36],
            ['600x600', '600 × 600 mm', '2 × 2 ft', 28, 28],
            ['300x600', '300 × 600 mm', '1 × 2 ft', 14, 28],
        ])->map(function ($size) use ($sizeLabels) {
            $size[] = $sizeLabels->first(fn ($label) => trim(preg_replace('/\D+/', 'x', $label), 'x') === $size[0]);
            return $size;
        })->filter(fn ($size) => $size[5] !== null);
        $finishLinks = ['glossy' => 'High gloss', 'matt' => 'Matt (R9)', 'carving' => 'Carving'];
        $mosaic = $categories->firstWhere('slug', 'porcelain-mosaic-tiles');
    @endphp

    <div class="hero-search-band">
        <div class="wrap">
            <form class="hero-search" action="{{ route('products.index') }}" method="get" role="search">
                <x-icon name="search" />
                <label class="sr-only" for="hero-q">Search products</label>
                <input id="hero-q" type="search" name="q" placeholder="Search a design, size or finish — e.g. Statuario 600×1200" autocomplete="off">
                <button class="btn btn--primary" type="submit">Search</button>
            </form>
            <ul class="home-stats">
                @if ($designCount)<li><b>{{ $designCount }}</b><span>designs in {{ $categories->where('products_count', '>', 0)->count() }} collections</span></li>@endif
                <li><b>&lt; 0.05%</b><span>water absorption (PGVT)</span></li>
                <li><b>Factory-direct</b><span>prices from Morbi, Gujarat</span></li>
                <li><b>Pan-India</b><span>truck delivery, samples on request</span></li>
            </ul>
        </div>
    </div>

    <section class="section section--white" id="categories">
        <div class="wrap">
            <div class="section__head">
                <div>
                    <span class="kicker">Collections</span>
                    <h2 class="section__title">Porcelain for every space</h2>
                </div>
                <a href="{{ route('products.index') }}" class="link-arrow">View all @if ($designCount){{ $designCount }} @endif designs <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="coll-grid">
                @foreach ($categories->where('products_count', '>', 0) as $category)
                    @php($photo = $category->image ?: ($collectionPhotos[$category->slug] ?? 'assets/tiles/porcious/super-white-room-1.webp'))
                    <a href="{{ $category->url() }}" class="coll-card">
                        <span class="coll-card__media"><img class="coll-card__img" src="{{ \App\Models\Product::assetUrl($photo) }}" alt="{{ $category['name'] }}" width="560" height="700" loading="lazy" decoding="async"></span>
                        <span class="coll-card__row">
                            <span class="coll-card__name">{{ $category['name'] }}</span>
                            <span class="coll-card__count">{{ $category->products_count }} designs</span>
                        </span>
                        @if ($category['blurb'])<span class="coll-card__blurb">{{ $category['blurb'] }}</span>@endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--tight" id="shop-by">
        <div class="wrap shop-by">
            <div>
                <h2>Shop by size</h2>
                <ul class="size-list">
                    @foreach ($sizeLinks as [$key, $size, $feet, $w, $h, $label])
                        <li><a class="size-link" href="{{ route('products.index', ['size' => [$label]]) }}" rel="nofollow"><i aria-hidden="true" style="width: {{ $w }}px; height: {{ $h }}px"></i><span><strong>{{ $size }}</strong><small>{{ $feet }}</small></span></a></li>
                    @endforeach
                    @if ($mosaic)
                        <li><a class="size-link" href="{{ $mosaic->url() }}"><i aria-hidden="true" style="width: 28px; height: 28px; border-style: dashed"></i><span><strong>Mosaic sheets</strong><small>On mesh</small></span></a></li>
                    @endif
                </ul>
            </div>
            <div>
                <h2>Shop by finish</h2>
                <ul class="finish-list">
                    @foreach ($finishLinks as $form => $label)
                        <li><a class="finish-link" href="{{ route('products.index', ['form' => [$form]]) }}" rel="nofollow">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="section section--white section--tight" id="applications">
        <div class="wrap">
            <div class="section__head">
                <div>
                    <span class="kicker">Shop by application</span>
                    <h2 class="section__title">Find the right tile for the space</h2>
                </div>
            </div>
            <div class="app-grid">
                @foreach ([
                    ['Living room', 'home', 'Gloss marble, satin stone and large slabs'],
                    ['Bedroom', 'wood', 'Warm wood looks and soft matt tiles'],
                    ['Kitchen', 'kitchen', 'Matt floors and easy-clean wall tiles'],
                    ['Bathroom', 'bath', 'Anti-skid floors, mosaics and marble walls'],
                    ['Lobby', 'building', 'Statement marble and onyx looks'],
                    ['Hotel', 'spark', 'Large formats, onyx and book-match'],
                    ['Showroom', 'layers', 'High gloss that shows off products'],
                    ['Office', 'grid', 'Hard-wearing matt and stone looks'],
                ] as [$app, $icon, $text])
                    <a href="{{ route('products.index', ['crop' => [$app]]) }}" class="app-card" rel="nofollow">
                        <span class="app-card__icon"><x-icon :name="$icon" :size="22" /></span>
                        <span><strong>{{ $app }}</strong><small>{{ $text }}</small></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.product-row', ['id' => 'most-inquired', 'kicker' => 'Best sellers', 'title' => 'Most inquired by dealers & builders', 'products' => $top])

    @include('partials.product-row', ['id' => 'trending', 'kicker' => 'Trending now', 'title' => 'Trending designs this week', 'products' => $trending, 'class' => 'section--white'])

    @include('partials.product-row', ['id' => 'recommended', 'kicker' => $campaign ? ($campaign->offer_text ?: 'Recommended') : 'Picked for you', 'title' => 'Recommended for you', 'products' => $recommended])

    <section class="section section--stone" id="how">
        <div class="wrap">
            <div class="section__head">
                <div>
                    <span class="kicker">How ordering works</span>
                    <h2 class="section__title">From design to delivery in four steps</h2>
                </div>
            </div>
            <ol class="steps">
                <li class="step"><h3>Choose designs</h3><p>Filter by collection, finish, size and application, and open the full technical details.</p></li>
                <li class="step"><h3>Send one inquiry</h3><p>Add the designs, sizes and area you need — like a shopping cart, minus the payment.</p></li>
                <li class="step"><h3>Approve price &amp; samples</h3><p>We reply with a delivered price for your city and courier samples for approval.</p></li>
                <li class="step"><h3>Truck dispatch from Morbi</h3><p>We confirm the order, pack it by batch and dispatch by truck or container on the agreed date.</p></li>
            </ol>
        </div>
    </section>

    <section class="dealer-band">
        <img class="dealer-band__img" src="{{ asset('assets/tiles/porcious/jeff-lewis-black-room-1.webp') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
        <div class="wrap dealer-band__inner">
            <div class="dealer-band__copy">
                <span class="kicker">For the trade</span>
                <h2>Become a dealer, distributor or importer</h2>
                <p>Grow your tile business with factory-direct porcelain tiles from Morbi: full truck or mixed loads, display support and private label.</p>
            </div>
            <div class="dealer-band__btns">
                <a class="btn btn--light btn--lg" href="{{ route('contact') }}">Send a dealership inquiry <x-icon name="arrow-right" :size="18" /></a>
                <a class="btn btn--outline btn--lg" href="#callback">Request a callback</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="wrap">
            <div class="section__head section__head--center">
                <div>
                    <span class="kicker">Why buy from our factory</span>
                    <h2 class="section__title">Manufacturer prices, export-grade quality</h2>
                </div>
            </div>
            <div class="feature-grid">
                <div class="feature">
                    <span class="feature__icon"><x-icon name="building" :size="26" /></span>
                    <h3>Direct from the factory</h3>
                    <p>No middlemen. Prices per sq m straight from our Morbi plant, with dealer, project and container rates.</p>
                </div>
                <div class="feature">
                    <span class="feature__icon"><x-icon name="shield" :size="26" /></span>
                    <h3>Tested quality</h3>
                    <p>Water absorption ≤ 0.5%, rectified edges and shade-sorted batches, tested in our in-house lab to EN 14411 / ISO 13006.</p>
                </div>
                <div class="feature">
                    <span class="feature__icon"><x-icon name="users" :size="26" /></span>
                    <h3>Dealers, builders &amp; importers</h3>
                    <p>Dealership, project supply and private label (OEM) orders welcome, with samples and display support.</p>
                </div>
                <div class="feature">
                    <span class="feature__icon"><x-icon name="truck" :size="26" /></span>
                    <h3>Export packing &amp; logistics</h3>
                    <p>5-ply cartons, fumigated pallets and FCL containers from Mundra port, with all export documents.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="wrap about-split">
            <img class="about-split__img" src="{{ asset('assets/tiles/porcious/taj-mahal-natural-edl-room-1.webp') }}" alt="Taj Mahal Natural porcelain tiles in a living room" width="560" height="700" loading="lazy" decoding="async">
            <div class="about-split__copy">
                <div>
                    <span class="kicker">The factory</span>
                    <h2 class="section__title">{{ $settings->get('site_name') }}</h2>
                    <p class="prose-lead">{{ $settings->get('about_intro') }}</p>
                    <a href="{{ route('page', 'about') }}" class="link-arrow">Read more about us <x-icon name="arrow-right" :size="16" /></a>
                </div>
                <div class="contact-card" id="callback">
                    <h3>Get a call back</h3>
                    <p>Leave your number — our sales team will call you about designs, prices, samples or dealership.</p>
                    <form method="post" action="{{ route('lead.callback') }}" class="lead-form lead-form--compact" novalidate data-lead-form="callback" data-ajax-form="callback">
                        @csrf
                        <x-form-guard />
                        <x-contact-field id="cb-contact" />
                        <div class="form-grid">
                            <div class="f">
                                <label for="cb-name">Name <em>(optional)</em></label>
                                <input id="cb-name" name="name" maxlength="100" autocomplete="name">
                            </div>
                            <div class="f">
                                <label for="cb-time">Best time to call</label>
                                <select id="cb-time" name="preferred_time">
                                    @foreach (['Any time', 'Morning (9–12)', 'Afternoon (12–4)', 'Evening (4–7)'] as $slot)<option>{{ $slot }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <button class="btn btn--primary btn--block" type="submit" data-track="callback_submit">Request a call back</button>
                        <p class="form-done" data-form-done hidden role="status"></p>
                    </form>
                    <div class="contact-card__btns contact-card__btns--row">
                        @if ($wa)
                            <a href="{{ $wa }}" class="btn btn--wa btn--block" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" /> WhatsApp</a>
                        @endif
                        @if ($settings->telUrl())
                            <a href="{{ $settings->telUrl() }}" class="btn btn--outline btn--block" data-track="call_click"><x-icon name="phone" /> {{ $settings->get('phone_primary') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
