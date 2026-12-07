@extends('layouts.site')

@section('title', $template->keyword.' Suppliers by City – India')
@section('description', 'Buy '.$template->keyword.' direct from the Morbi factory, delivered to '.$cities->flatten()->count().' cities across India. Pick your city for local delivery times and prices.')
@section('no_lead_banner', '1')

@push('head')
    {!! \App\Support\Seo::script(\App\Support\Seo::breadcrumbs([['Home', route('home')], ['Cities', route('cities.index')], [$template->keyword, null]])) !!}
@endpush

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
                <a href="{{ route('cities.index') }}">Cities</a><x-icon name="chevron-right" :size="14" />
                <span aria-current="page">{{ $template->keyword }}</span>
            </nav>
            <h1 class="page-hero__title">{{ $template->keyword }} suppliers across India</h1>
            <p class="page-hero__lead">{{ $template->category->intro ?: $template->category->blurb }} Choose your city for delivery times and a local inquiry form.</p>
            <div class="hero__actions"><a href="{{ $template->category->url() }}" class="btn btn--light">See all {{ $template->category->name }}</a></div>
        </div>
    </section>
    <section class="section">
        <div class="wrap city-states">
            @foreach ($cities as $state => $list)
                <div class="city-state">
                    <h2>{{ $state }}</h2>
                    <ul>@foreach ($list as $c)<li><a href="{{ $c->pageUrl($template) }}">{{ $template->keyword }} in {{ $c->name }}</a></li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </section>
@endsection
