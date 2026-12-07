@extends('layouts.site')

@php
    $siteName = $settings->get('site_name');
    $author = $post->blogAuthor;
    $faqs = $post->faqList();
    $wa = $settings->pageWhatsappUrl('whatsapp_blog_message', ['page_title' => $post->title], $post->whatsapp_message);
    $forms = $post->formsAt();
    [$intro, $first, $second] = \App\Models\BlogPost::splitBody($body);
    $graph = [
        array_filter([
            '@type' => 'BlogPosting',
            'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
            'description' => $post->meta_description ?: $post->summary(160),
            'image' => $post->imageUrl(),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'author' => $author
                ? array_filter(['@type' => 'Person', 'name' => $author->name, 'url' => $author->url(), 'jobTitle' => $author->role])
                : ['@type' => 'Organization', 'name' => $post->author ?: $siteName],
            'publisher' => ['@id' => url('/').'#organization'],
            'mainEntityOfPage' => $post->url(),
            'keywords' => $post->tags ? implode(', ', $post->tags) : null,
            'wordCount' => str_word_count(strip_tags((string) $post->body)),
        ]),
        \App\Support\Seo::breadcrumbs(array_values(array_filter([
            ['Home', route('home')], ['Blog', route('blog.index')],
            $post->category ? [$post->category->name, $post->category->url()] : null,
            [$post->title, null],
        ]))),
    ];
    if ($faqs) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
    }
@endphp

@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: $post->summary(155))
@section('og_type', 'article')
@if ($preview || $post->noindex) @section('noindex', $preview ? 'noindex, nofollow' : 'noindex, follow') @endif
@if (\App\Support\SeoFields::canonical($post)) @section('canonical', \App\Support\SeoFields::canonical($post)) @endif
@if ($shareImg = \App\Support\SeoFields::ogImage($post) ?? $post->imageUrl()) @section('og_image', $shareImg) @endif

@push('head')
    @if ($post->published_at)<meta property="article:published_time" content="{{ $post->published_at->toAtomString() }}">@endif
    <meta property="article:modified_time" content="{{ $post->updated_at?->toAtomString() }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} blog" href="{{ route('blog.feed') }}">
    {!! \App\Support\Seo::script($graph) !!}
@endpush

@section('content')
    @if ($preview)
        <div class="preview-bar" role="status">Preview — {{ ucfirst($post->status()) }}{{ $post->status() === 'scheduled' ? ' for '.$post->published_at->format('j M Y, h:i A') : '' }}. Only people with this link can see it.</div>
    @endif
    <section class="page-hero page-hero--post">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" />
                <a href="{{ route('blog.index') }}">Blog</a><x-icon name="chevron-right" :size="14" />
                @if ($post->category)<a href="{{ $post->category->url() }}">{{ $post->category->name }}</a><x-icon name="chevron-right" :size="14" />@endif
                <span aria-current="page">{{ \Illuminate\Support\Str::limit($post->title, 60) }}</span>
            </nav>
            <h1 class="page-hero__title">{{ $post->title }}</h1>
            <p class="post-meta">
                @if ($author)By <a href="{{ $author->url() }}">{{ $author->name }}</a> · @elseif ($post->author)By {{ $post->author }} · @endif
                @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time> · @endif
                @if ($post->wasUpdated())Updated <time datetime="{{ $post->updated_at->toDateString() }}">{{ $post->updated_at->format('j F Y') }}</time> · @endif
                {{ $post->readingMinutes() }} min read
            </p>
        </div>
    </section>

    <section class="section section--post">
        <div class="wrap post-layout">
            <article class="post">
                @if ($post->imageUrl())
                    <img class="post__image" src="{{ $post->imageUrl() }}" alt="{{ $post->image_alt ?: $post->title }}" fetchpriority="high" decoding="async" width="1200" height="630">
                @endif

                @if ($post->key_takeaways)
                    <div class="takeaways">
                        <p class="takeaways__title">Key takeaways</p>
                        <ul>@foreach ($post->key_takeaways as $point)<li>{{ $point }}</li>@endforeach</ul>
                    </div>
                @endif

                @if ($toc)
                    <details class="toc" open>
                        <summary>In this article</summary>
                        <ol>
                            @foreach ($toc as $item)
                                <li class="toc__l{{ $item['level'] }}"><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                {{-- Body HTML is written by admins (Admin → Blog) and cleaned on save. --}}
                <div class="prose prose--flat post__body">
                    {!! $intro !!}
                    @if (in_array('top', $forms, true)) @include('site.blog.inline-form', ['pos' => 'top']) @endif
                    {!! $first !!}
                    @if (in_array('middle', $forms, true) && $second !== '') @include('site.blog.inline-form', ['pos' => 'middle']) @endif
                    {!! $second !!}
                </div>

                @if ($faqs)
                    <section class="post-faq" id="faq">
                        <h2>Frequently asked questions</h2>
                        @foreach ($faqs as $faq)
                            <details class="faq"><summary>{{ $faq['q'] }}</summary><p>{{ $faq['a'] }}</p></details>
                        @endforeach
                    </section>
                @endif

                @if (in_array('bottom', $forms, true)) @include('site.blog.inline-form', ['pos' => 'bottom']) @endif

                <div class="post-end-cta">
                    <div>
                        <p class="post-end-cta__title">Need tiles for a project?</p>
                        <p>Send an inquiry with the space and area — get designs, sizes and factory prices, usually within one working day.</p>
                    </div>
                    <div class="post-end-cta__btns">
                        <a href="{{ route('contact') }}" class="btn btn--primary" data-inquiry="" @if ($post->category?->category_id) data-category="{{ $post->category->category_id }}" @endif data-context="Blog: {{ \Illuminate\Support\Str::limit($post->title, 100) }}" data-track="inquiry_click">Send an inquiry</a>
                        @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> WhatsApp</a>@endif
                    </div>
                </div>

                @if ($author)
                    <div class="author-box">
                        @if ($author->photoUrl())<img src="{{ $author->photoUrl() }}" alt="{{ $author->name }}" width="72" height="72" loading="lazy" class="author-box__photo">@else<span class="author-box__photo author-box__photo--ph">{{ $author->initials() }}</span>@endif
                        <div>
                            <p class="author-box__name"><a href="{{ $author->url() }}">{{ $author->name }}</a>@if ($author->role) <span>· {{ $author->role }}</span>@endif</p>
                            @if ($author->bio)<p>{{ \Illuminate\Support\Str::limit($author->bio, 300) }}</p>@endif
                            @if ($author->credentials)<p class="author-box__cred">{{ $author->credentials }}</p>@endif
                        </div>
                    </div>
                @endif

                @if ($post->tags)
                    <p class="post__tags">@foreach ($post->tags as $tag)<a href="{{ route('blog.tag', \App\Models\BlogPost::tagSlug($tag)) }}" class="chip chip--line">{{ $tag }}</a>@endforeach</p>
                @endif
            </article>

            <aside class="post-side">
                <div class="post-side__sticky">
                    @foreach ($post->sidebar() as $block)
                        @switch($block)
                            @case('inquiry')
                                <div class="post-cta">
                                    <p class="post-cta__title">Planning a tile project?</p>
                                    <p>Tell us the space, the area in sq ft or sq m and the look you want. We'll suggest designs and send a quote.</p>
                                    <a href="{{ route('contact') }}" class="btn btn--light btn--block" data-inquiry="" @if ($post->category?->category_id) data-category="{{ $post->category->category_id }}" @endif data-context="Blog: {{ \Illuminate\Support\Str::limit($post->title, 100) }}" data-track="inquiry_click">Send an inquiry</a>
                                </div>
                                @break
                            @case('whatsapp')
                                @if ($wa)<a href="{{ $wa }}" class="btn btn--wa btn--block post-side__wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" :size="18" /> Ask on WhatsApp</a>@endif
                                @break
                            @case('products')
                                @if ($products->isNotEmpty())
                                    <div class="side-box">
                                        <p class="side-box__title">Tiles for this</p>
                                        <ul class="side-products">
                                            @foreach ($products->take(3) as $product)
                                                <li><a href="{{ $product->url() }}"><x-product-image :product="$product" /><span><strong>{{ $product->name }}</strong><small>{{ $product->variants->first()?->label }}</small></span></a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                                @break
                            @case('lead')
                                <div class="side-box">
                                    <p class="side-box__title">Get a call back</p>
                                    <form method="post" action="{{ route('lead.callback') }}" data-ajax-form="blog-side" data-lead-form="blog" novalidate>
                                        @csrf
                                        <x-form-guard />
                                        <input type="hidden" name="message" value="Callback from the blog article “{{ \Illuminate\Support\Str::limit($post->title, 150) }}”.">
                                        <x-contact-field id="side-contact" label="Mobile number or email" :hide-label="true" />
                                        <button class="btn btn--primary btn--block" type="submit">Call me back</button>
                                        <p class="form-done" data-form-done hidden role="status"></p>
                                    </form>
                                </div>
                                @break
                            @case('popular')
                                @if ($popular->isNotEmpty())
                                    <div class="side-box">
                                        <p class="side-box__title">Popular articles</p>
                                        <ol class="side-posts">@foreach ($popular as $item)<li><a href="{{ $item->url() }}">{{ $item->title }}</a></li>@endforeach</ol>
                                    </div>
                                @endif
                                @break
                            @case('search')
                                <form method="get" action="{{ route('blog.index') }}" class="side-box side-search" role="search">
                                    <input type="search" name="q" placeholder="Search articles" aria-label="Search articles">
                                    <button class="btn btn--outline btn--sm" type="submit"><x-icon name="search" :size="16" /></button>
                                </form>
                                @break
                        @endswitch
                    @endforeach
                </div>
            </aside>
        </div>
    </section>

    @if ($products->isNotEmpty())
        <section class="section section--white">
            <div class="wrap">
                <div class="section__head"><h2 class="section__title">Tiles mentioned in this article</h2></div>
                <div class="product-grid">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <div class="section__head">
                    <h2 class="section__title">More articles</h2>
                    <a href="{{ route('blog.index') }}" class="link-arrow">All articles <x-icon name="arrow-right" :size="16" /></a>
                </div>
                <div class="blog-grid">
                    @foreach ($related as $item)
                        @include('site.blog.card', ['post' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
