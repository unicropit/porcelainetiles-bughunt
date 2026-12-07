@extends('layouts.site')

@php
    $siteName = $settings->get('site_name');
    $heading = $current?->name ?? ($term !== '' ? 'Search results' : 'All products');
    $filtered = $term !== '' || $forms || $crops || $sizes || $sort !== 'featured';
@endphp

@section('title', $current ? ($current->meta_title ?: \App\Support\Seo::template('category', 'title', ['name' => $current->name, 'count' => $products->total()])) : ($term !== '' ? 'Search: '.$term : 'Porcelain & Vitrified Tiles – All Collections'))
@section('description', $current ? ($current->meta_description ?: \App\Support\Seo::template('category', 'description', ['name' => $current->name, 'blurb' => $current->blurb, 'count' => $products->total()])) : 'Browse porcelain tiles from '.$siteName.': PGVT, GVT, large slabs, wooden plank, full body, outdoor, parking and wall tiles. Get factory prices.')

@if ($products->currentPage() > 1 || $filtered || $current?->noindex)
    @section('noindex', 'noindex, follow')
@endif
@if ($current)
    @if (\App\Support\SeoFields::canonical($current)) @section('canonical', \App\Support\SeoFields::canonical($current)) @endif
    @if ($shareImg = \App\Support\SeoFields::ogImage($current) ?? ($current->image ? \App\Models\Product::assetUrl($current->image) : null)) @section('og_image', $shareImg) @endif
@endif

@push('head')
    {!! \App\Support\Seo::script(array_values(array_filter([
        [
            '@type' => 'CollectionPage',
            'name' => $heading,
            'url' => $current ? $current->url() : route('products.index'),
            'isPartOf' => ['@id' => url('/').'#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->total(),
                'itemListElement' => $products->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => ($products->firstItem() ?? 1) + $i, 'url' => $p->url(), 'name' => $p->name])->all(),
            ],
        ],
        \App\Support\Seo::breadcrumbs(array_values(array_filter([['Home', route('home')], ['Products', route('products.index')], $current ? [$current->name, $current->url()] : null]))),
    ]))) !!}
@endpush

@section('content')
    <section class="page-hero page-hero--compact">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" :size="14" />
                @if ($current)
                    <a href="{{ route('products.index') }}">Products</a>
                    <x-icon name="chevron-right" :size="14" />
                    <span aria-current="page">{{ $current->name }}</span>
                @else
                    <span aria-current="page">Products</span>
                @endif
            </nav>
            <h1 class="page-hero__title">{{ $heading }}</h1>
            <p class="page-hero__lead">
                @if ($term !== '')
                    {{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }} matching “{{ $term }}”
                @else
                    {{ $current?->blurb ?? 'Explore the complete range by collection, finish, size and application.' }}
                @endif
            </p>
        </div>
    </section>

    <section class="section section--tight">
        <div class="wrap catalog">
            <aside class="catalog__side" aria-label="Filters">
                <form method="get" action="{{ url()->current() }}" class="filters" data-filters>
                    @if ($term !== '')<input type="hidden" name="q" value="{{ $term }}">@endif
                    <input type="hidden" name="sort" value="{{ $sort }}">

                    <div class="filters__group">
                        <h2 class="filters__title">Categories</h2>
                        <ul class="filters__cats">
                            <li><a href="{{ route('products.index', array_filter(['q' => $term])) }}" class="{{ $current ? '' : 'is-active' }}">All products</a></li>
                            @foreach ($categories as $category)
                                <li>
                                    <a href="{{ route('products.category', array_filter(['category' => $category->slug, 'q' => $term])) }}" class="{{ $current?->is($category) ? 'is-active' : '' }}">
                                        {{ $category->name }} <span>{{ $category->products_count }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($formCounts->isNotEmpty())
                        <div class="filters__group">
                            <h2 class="filters__title">Finish</h2>
                            @foreach (config('unicrop.product_forms') as $key => $label)
                                @continue(! isset($formCounts[$key]))
                                <label class="filters__check">
                                    <input type="checkbox" name="form[]" value="{{ $key }}" @checked(in_array($key, $forms, true)) data-autosubmit>
                                    <span>{{ $label }}</span>
                                    <em>{{ $formCounts[$key] }}</em>
                                </label>
                            @endforeach
                            <noscript><button class="btn btn--outline btn--sm" type="submit">Apply</button></noscript>
                        </div>
                    @endif

                    @if ($sizeCounts->isNotEmpty())
                        <div class="filters__group">
                            <h2 class="filters__title">Size</h2>
                            @foreach ($sizeCounts as $size => $count)
                                <label class="filters__check">
                                    <input type="checkbox" name="size[]" value="{{ $size }}" @checked(in_array($size, $sizes, true)) data-autosubmit>
                                    <span>{{ $size }}</span>
                                    <em>{{ $count }}</em>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if ($cropCounts->isNotEmpty())
                        <div class="filters__group">
                            <h2 class="filters__title">Application</h2>
                            @foreach ($cropCounts as $crop => $count)
                                <label class="filters__check">
                                    <input type="checkbox" name="crop[]" value="{{ $crop }}" @checked(in_array($crop, $crops, true)) data-autosubmit>
                                    <span>{{ $crop }}</span>
                                    <em>{{ $count }}</em>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if ($filtered)
                        <a href="{{ $current ? $current->url() : route('products.index') }}" class="filters__clear"><x-icon name="x" :size="14" /> Clear filters</a>
                    @endif
                </form>
            </aside>

            <div class="catalog__main">
                <div class="catalog__bar">
                    <form method="get" action="{{ url()->current() }}" class="catalog__search" role="search">
                        @foreach ($forms as $f)<input type="hidden" name="form[]" value="{{ $f }}">@endforeach
                        @foreach ($crops as $c)<input type="hidden" name="crop[]" value="{{ $c }}">@endforeach
                        @foreach ($sizes as $z)<input type="hidden" name="size[]" value="{{ $z }}">@endforeach
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <x-icon name="search" :size="18" />
                        <label class="sr-only" for="catalog-q">Search {{ $current ? 'in '.$current->name : 'products' }}</label>
                        <input id="catalog-q" type="search" name="q" value="{{ $term }}" placeholder="Search {{ $current ? 'in '.$current->name : 'all products' }}…">
                    </form>
                    <div class="catalog__count">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</div>
                    <form method="get" action="{{ url()->current() }}" class="catalog__sort">
                        @if ($term !== '')<input type="hidden" name="q" value="{{ $term }}">@endif
                        @foreach ($forms as $f)<input type="hidden" name="form[]" value="{{ $f }}">@endforeach
                        @foreach ($crops as $c)<input type="hidden" name="crop[]" value="{{ $c }}">@endforeach
                        @foreach ($sizes as $z)<input type="hidden" name="size[]" value="{{ $z }}">@endforeach
                        <label for="sort">Sort</label>
                        <select id="sort" name="sort" data-autosubmit>
                            @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </form>
                </div>

                @php
                    // Quick "look" chips (redesign): a one-tap search inside this collection, shown only when it finds designs.
                    $looks = collect(['Statuario', 'Calacatta', 'Onyx', 'Gold', 'Black', 'Grey', 'Beige', 'White'])
                        ->mapWithKeys(fn ($look) => [$look => rescue(fn () => \App\Models\Product::visible()
                            ->when($current, fn ($q) => $q->where('category_id', $current->id))
                            ->search($look)->count(), 0, report: false)])
                        ->filter();
                @endphp
                @if ($looks->count() > 1)
                    <nav class="looks" aria-label="Browse by look">
                        <a href="{{ url()->current() }}" class="looks__chip {{ $term === '' ? 'is-active' : '' }}" @if ($term === '') aria-current="true" @endif>All looks</a>
                        @foreach ($looks as $look => $count)
                            @php($on = strcasecmp($term, $look) === 0)
                            <a href="{{ url()->current().'?'.http_build_query(['q' => $look]) }}" class="looks__chip {{ $on ? 'is-active' : '' }}" @if ($on) aria-current="true" @endif rel="nofollow">{{ $look }} <span>{{ $count }}</span></a>
                        @endforeach
                    </nav>
                @endif

                @if ($products->isEmpty())
                    <div class="notice">
                        <x-icon name="search" :size="22" />
                        <div>
                            <strong>No products found{{ $term !== '' ? ' for “'.$term.'”' : '' }}.</strong>
                            <p>Try another search or collection, or ask us directly — we make many more designs and sizes than are listed here.</p>
                            <div class="notice__btns">
                                <a href="{{ route('products.index') }}" class="btn btn--outline btn--sm">View all tiles</a>
                                @if ($wa = $settings->whatsappUrl('Hello, I am looking for '.($term ?: 'a tile design').'. Can you help?'))
                                    <a href="{{ $wa }}" class="btn btn--wa btn--sm" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="16" /> Ask on WhatsApp</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="product-grid">
                        @foreach ($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    {{ $products->onEachSide(1)->links('partials.pagination-site') }}
                @endif

                @if ($current?->description && $products->onFirstPage())
                    <div class="prose prose--flat catalog__about">{!! $current->description !!}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
