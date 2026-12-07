{{-- Customer dashboard shell (requirements 14.5): sidebar navigation, collapsible on mobile. --}}
@extends('layouts.site')

@section('noindex', '1')
@section('no_lead_banner', '1')
@section('body_class', 'page-account')

@section('content')
    @php
        $menu = [
            ['account.dashboard', 'Dashboard', 'grid'],
            ['account.inquiries', 'My inquiries', 'inbox'],
            ['account.calculator', 'Tile calculator', 'layers'],
            ['account.quotations', 'Quotations', 'quote'],
            ['account.tickets', 'Support tickets', 'mail'],
            ['account.products', 'Products', 'spark'],
            ['account.profile', 'Profile & contact', 'user'],
            ['account.contact', 'Contact us', 'phone'],
        ];
    @endphp
    <div class="wrap acct">
        <details class="acct__nav" data-acct-nav open>
            <summary><x-icon name="menu" :size="18" /> My account <span class="acct__who">{{ $customer->displayName() }}</span></summary>
            <nav aria-label="My account">
                @foreach ($menu as [$route, $label, $icon])
                    <a href="{{ route($route) }}" class="acct__link {{ request()->routeIs($route.'*') ? 'is-active' : '' }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" :size="18" /> {{ $label }}</a>
                @endforeach
                <form method="post" action="{{ route('account.logout') }}">
                    @csrf
                    <button class="acct__link acct__link--btn" type="submit"><x-icon name="logout" :size="18" /> Log out</button>
                </form>
            </nav>
        </details>

        <main class="acct__main">
            @if (session('status'))
                <div class="notice notice--ok" role="status"><x-icon name="check" :size="18" /> <div>{{ session('status') }}</div></div>
            @endif
            @yield('account')
        </main>
    </div>
@endsection
