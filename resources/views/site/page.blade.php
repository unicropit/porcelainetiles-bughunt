@extends('layouts.site')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: ($page->body ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($page->body))), 155) : $settings->get('meta_description')))
@if ($page->noindex) @section('noindex', 'noindex, follow') @endif
@if (\App\Support\SeoFields::canonical($page)) @section('canonical', \App\Support\SeoFields::canonical($page)) @endif
@if ($shareImg = \App\Support\SeoFields::ogImage($page)) @section('og_image', $shareImg) @endif

@push('head')
    {!! \App\Support\Seo::script(\App\Support\Seo::breadcrumbs([['Home', route('home')], [$page->title, null]])) !!}
@endpush

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" /><span aria-current="page">{{ $page->title }}</span>
            </nav>
            <h1 class="page-hero__title">{{ $page->title }}</h1>
        </div>
    </section>

    <section class="section">
        <div class="wrap">
            {{-- Body HTML is written by admins in Admin → Pages. --}}
            <article class="prose">{!! $page->body !!}</article>
        </div>
    </section>
@endsection
