@php
    $tel = $settings->telUrl();
    $wa = $settings->whatsappUrl();
    $account = \App\Support\CustomerSession::current(request());
    $showBusiness = $settings->get('show_business_inquiry', '1') === '1';
    $nav = [
        ['label' => 'Home', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Products', 'url' => route('products.index'), 'active' => request()->routeIs('products.*'), 'mega' => true],
        ['label' => 'About', 'url' => route('page', 'about'), 'active' => request()->is('about')],
        ['label' => 'Blog', 'url' => route('blog.index'), 'active' => request()->routeIs('blog.*')],
        ['label' => 'Contact', 'url' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
@endphp

@if ($showLeadBanner ?? false)
    @include('partials.lead-banner')
@endif

<header class="header" data-header>
    <div class="wrap header__inner">
        <x-logo />

        <nav class="nav" aria-label="Main">
            <ul class="nav__list">
                @foreach ($nav as $item)
                    <li class="nav__item {{ !empty($item['mega']) ? 'has-mega' : '' }}">
                        <a href="{{ $item['url'] }}" class="nav__link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                            {{ $item['label'] }}
                            @if (!empty($item['mega']))<x-icon name="chevron-down" :size="16" />@endif
                        </a>
                        @if (!empty($item['mega']))
                            <div class="mega" role="region" aria-label="Product categories">
                                <div class="mega__grid">
                                    @foreach ($categories as $category)
                                        <a href="{{ $category->url() }}" class="mega__link">
                                            <span class="mega__icon"><x-icon :name="$category['icon']" :size="18" /></span>
                                            {{ $category['name'] }}
                                        </a>
                                    @endforeach
                                </div>
                                <a href="{{ route('products.index') }}" class="mega__all">View all products <x-icon name="arrow-right" :size="16" /></a>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="header__actions">
            <button type="button" class="icon-btn header__search" aria-label="Search products" aria-expanded="false" aria-controls="site-search" data-search-toggle><x-icon name="search" /></button>

            <div class="cbw" data-callback-wrap>
                <button type="button" class="hbtn hbtn--line" aria-haspopup="dialog" aria-expanded="false" aria-controls="callback-pop" data-callback-toggle data-track="callback_open">
                    <x-icon name="phone" :size="18" /><span class="hbtn__text">Callback</span>
                </button>
                @include('partials.callback-popover')
            </div>

            @if ($wa)
                <a href="{{ $wa }}" class="hbtn hbtn--wa" target="_blank" rel="noopener" data-track="whatsapp_click" aria-label="Chat on WhatsApp"><x-icon name="whatsapp" :size="18" /><span class="hbtn__text">WhatsApp</span></a>
            @endif

            @if ($showBusiness)
                <button type="button" class="hbtn hbtn--dark" data-open-dialog="business-inquiry" data-track="business_open" aria-label="Business inquiry"><x-icon name="building" :size="18" /><span class="hbtn__text">Business Inquiry</span></button>
            @endif

            @if ($account)
                <a href="{{ route('account.dashboard') }}" class="icon-btn header__account" aria-label="My account" title="My account"><x-icon name="user" /></a>
            @endif

            <button class="icon-btn nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="drawer" data-drawer-open>
                <x-icon name="menu" />
            </button>
        </div>
    </div>
</header>

<div class="search-pop" id="site-search" hidden data-search>
    <div class="wrap">
        <form action="{{ route('products.index') }}" method="get" role="search" class="search-pop__form" autocomplete="off">
            <x-icon name="search" />
            <label class="sr-only" for="site-q">Search products</label>
            <input id="site-q" type="search" name="q" placeholder="Search tiles, e.g. statuario, 600×1200, wooden plank, parking…" data-suggest="{{ route('search.suggest') }}" aria-autocomplete="list" aria-controls="site-suggest">
            <button class="btn btn--primary btn--sm" type="submit">Search</button>
        </form>
        <ul class="suggest" id="site-suggest" role="listbox" hidden></ul>
    </div>
</div>

<div class="drawer" id="drawer" hidden data-drawer>
    <div class="drawer__backdrop" data-drawer-close></div>
    <div class="drawer__panel" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="drawer__head">
            <x-logo />
            <button class="icon-btn" type="button" aria-label="Close menu" data-drawer-close><x-icon name="close" /></button>
        </div>
        <form action="{{ route('products.index') }}" method="get" role="search" class="drawer__search">
            <x-icon name="search" :size="18" />
            <label class="sr-only" for="drawer-q">Search products</label>
            <input id="drawer-q" type="search" name="q" placeholder="Search tiles…">
        </form>
        <nav aria-label="Mobile">
            <a href="{{ route('home') }}" class="drawer__link">Home</a>
            <details class="drawer__group" @if (request()->routeIs('products.*')) open @endif>
                <summary class="drawer__link">Products <x-icon name="chevron-down" :size="18" /></summary>
                <a href="{{ route('products.index') }}" class="drawer__sublink"><strong>All products</strong></a>
                @foreach ($categories as $category)
                    <a href="{{ $category->url() }}" class="drawer__sublink">{{ $category['name'] }}</a>
                @endforeach
            </details>
            <a href="{{ route('page', 'about') }}" class="drawer__link">About</a>
            <a href="{{ route('blog.index') }}" class="drawer__link">Blog</a>
            <a href="{{ route('contact') }}" class="drawer__link">Contact</a>
            @if ($account)
                <a href="{{ route('account.dashboard') }}" class="drawer__link"><x-icon name="user" :size="18" /> My account</a>
            @else
                <a href="{{ route('account.login') }}" class="drawer__link"><x-icon name="user" :size="18" /> Log in</a>
            @endif
        </nav>
        <div class="drawer__actions">
            @if ($showBusiness)
                <button type="button" class="btn btn--primary btn--block" data-open-dialog="business-inquiry" data-drawer-close><x-icon name="building" :size="18" /> Business inquiry</button>
            @endif
            @if ($tel)
                <a href="{{ $tel }}" class="btn btn--outline btn--block" data-track="call_click"><x-icon name="phone" /> Call {{ $settings->get('phone_primary') }}</a>
            @endif
        </div>
    </div>
</div>
