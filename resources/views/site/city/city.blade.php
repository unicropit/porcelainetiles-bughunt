@extends('layouts.site')

@section('title', 'Porcelain & Vitrified Tiles in '.$city->name)
@section('description', 'Buy porcelain, vitrified, wooden plank, parking and wall tiles in '.$city->name.($city->state ? ', '.$city->state : '').' direct from the Morbi factory. Delivery '.($city->delivery_time ?: 'in 3–7 days').'.')
@section('no_lead_banner', '1')
@if ($city->noindex) @section('noindex', 'noindex, follow') @endif

@push('head')
    {!! \App\Support\Seo::script(\App\Support\Seo::breadcrumbs([['Home', route('home')], ['Cities', route('cities.index')], [$city->name, null]])) !!}
@endpush

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
                <a href="{{ route('cities.index') }}">Cities</a><x-icon name="chevron-right" :size="14" />
                <span aria-current="page">{{ $city->name }}</span>
            </nav>
            <h1 class="page-hero__title">Tiles in {{ $city->name }}</h1>
            <p class="page-hero__lead">{{ $city->intro ?: 'Factory-direct porcelain and vitrified tiles for dealers, builders and projects in '.$city->name.'.' }}</p>
        </div>
    </section>
    <section class="section">
        <div class="wrap">
            <div class="cat-grid">
                @foreach ($templates as $t)
                    <a href="{{ $city->pageUrl($t) }}" class="cat-card">
                        <span class="cat-card__icon"><x-icon :name="$t->category->icon ?: 'grid'" :size="24" /></span>
                        <span class="cat-card__name">{{ $t->keyword }} in {{ $city->name }}</span>
                        @if ($t->category->blurb)<span class="cat-card__blurb">{{ $t->category->blurb }}</span>@endif
                    </a>
                @endforeach
            </div>
            @if ($nearby->isNotEmpty())
                <h2 class="city-links__title" style="margin-top:32px">Nearby cities</h2>
                <p class="chips">@foreach ($nearby as $n)<a href="{{ $n->hubUrl() }}" class="chip chip--line">{{ $n->name }}</a>@endforeach</p>
            @endif
        </div>
    </section>
@endsection
