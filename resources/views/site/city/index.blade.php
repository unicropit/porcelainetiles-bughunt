@extends('layouts.site')

@section('title', 'Tile Supply Across India – Cities We Deliver To')
@section('description', 'Porcelain and vitrified tiles delivered from Morbi to cities across India. Find your city for delivery times, local pages and inquiries.')
@section('no_lead_banner', '1')

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" /><span aria-current="page">Cities</span></nav>
            <h1 class="page-hero__title">Tiles delivered across India</h1>
            <p class="page-hero__lead">We dispatch from Morbi, Gujarat, by truck to dealers, builders and projects in these cities.</p>
            @if ($templates->isNotEmpty())
                <p class="chips">@foreach ($templates as $t)<a href="{{ $t->hubUrl() }}" class="chip">{{ $t->keyword }}</a>@endforeach</p>
            @endif
        </div>
    </section>
    <section class="section">
        <div class="wrap city-states">
            @forelse ($cities as $state => $list)
                <div class="city-state">
                    <h2>{{ $state }}</h2>
                    <ul>@foreach ($list as $c)<li><a href="{{ $c->hubUrl() }}">{{ $c->name }}</a></li>@endforeach</ul>
                </div>
            @empty
                <p class="muted">City pages are coming soon.</p>
            @endforelse
        </div>
    </section>
@endsection
