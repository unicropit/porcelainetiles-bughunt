@extends('layouts.site')

@php
    $pageNo = $posts->currentPage() > 1 ? ' — Page '.$posts->currentPage() : '';
    $author = $author ?? null;
    $tag = $tag ?? null;
    $crumb = $current?->name ?? ($author ? 'Authors' : ($tag ? 'Tags' : null));
@endphp

@section('title', $title.$pageNo)
@section('description', ($description ?? null) ?: ($current
    ? 'Articles on '.strtolower($current->name).' from our tile team: practical guides for dealers, builders, architects and contractors in India.'
    : 'Practical guides on porcelain and vitrified tiles: choosing sizes and finishes, installation, outdoor and parking tiles and buying direct from Morbi.'))
@if ($term !== '' || $posts->currentPage() > 1)
    @section('noindex', '1')
@endif

@push('head')
    @if ($posts->previousPageUrl())<link rel="prev" href="{{ $posts->previousPageUrl() }}">@endif
    @if ($posts->nextPageUrl())<link rel="next" href="{{ $posts->nextPageUrl() }}">@endif
    <link rel="alternate" type="application/rss+xml" title="{{ $settings->get('site_name') }} blog" href="{{ route('blog.feed') }}">
    @php
        $crumbs = array_values(array_filter([['Home', route('home')], ['Blog', route('blog.index')], $crumb ? [$heading, null] : null]));
        $graph = [\App\Support\Seo::breadcrumbs($crumbs)];
        if ($author) {
            $graph[] = array_filter(['@type' => 'ProfilePage', 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $author->name, 'jobTitle' => $author->role, 'description' => $author->bio, 'image' => $author->photoUrl(), 'url' => $author->url(), 'worksFor' => ['@id' => url('/').'#organization']])]);
        }
    @endphp
    {!! \App\Support\Seo::script($graph) !!}
@endpush

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
                @if ($crumb)
                    <a href="{{ route('blog.index') }}">Blog</a><x-icon name="chevron-right" :size="14" /><span aria-current="page">{{ $heading }}</span>
                @else
                    <span aria-current="page">Blog</span>
                @endif
            </nav>
            <h1 class="page-hero__title">{{ $heading }}</h1>
            @if ($author)
                <div class="author-hero">
                    @if ($author->photoUrl())<img src="{{ $author->photoUrl() }}" alt="{{ $author->name }}" width="96" height="96" class="author-hero__photo">@else<span class="author-hero__photo author-hero__photo--ph">{{ $author->initials() }}</span>@endif
                    <div>
                        @if ($author->role)<p class="author-hero__role">{{ $author->role }}</p>@endif
                        @if ($author->bio)<p class="page-hero__lead">{{ $author->bio }}</p>@endif
                        @if ($author->credentials)<p class="author-hero__cred">{{ $author->credentials }}</p>@endif
                    </div>
                </div>
            @else
                <p class="page-hero__lead">{{ ($intro ?? null) ?: 'Practical advice on choosing, installing and buying porcelain tiles, from our Morbi team.' }}</p>
            @endif
        </div>
    </section>

    <section class="section">
        <div class="wrap">
            <div class="blog-bar">
                @if ($blogCategories->count() > 1)
                    <nav class="blog-cats" aria-label="Blog categories">
                        <a href="{{ route('blog.index') }}" class="chip {{ $current ? 'chip--line' : '' }}">All articles</a>
                        @foreach ($blogCategories as $cat)
                            <a href="{{ $cat->url() }}" class="chip {{ $current?->is($cat) ? '' : 'chip--line' }}">{{ $cat->name }}</a>
                        @endforeach
                    </nav>
                @endif
                <form method="get" action="{{ $current ? $current->url() : route('blog.index') }}" class="blog-search" role="search">
                    <input type="search" name="q" value="{{ $term }}" placeholder="Search articles" aria-label="Search articles">
                    <button class="btn btn--primary btn--sm" type="submit"><x-icon name="search" :size="16" /> Search</button>
                </form>
            </div>

            @if ($posts->isEmpty())
                <p class="muted">No articles found{{ $term !== '' ? ' for "'.$term.'"' : '' }}.</p>
            @else
                <div class="blog-grid">
                    @foreach ($posts as $post)
                        @include('site.blog.card', ['post' => $post, 'eager' => $loop->index < 3])
                    @endforeach
                </div>
                {{ $posts->onEachSide(1)->links('partials.pagination-site') }}
            @endif
        </div>
    </section>
@endsection
