{{-- Mobile sticky footer bar (requirements 5.1, 15.1): Home, Products, WhatsApp, Call Now + Inquiry. Hidden on desktop. --}}
@php($wa = $settings->whatsappUrl())
<nav class="mbar" aria-label="Quick actions">
    <a href="{{ route('home') }}" class="mbar__btn {{ request()->routeIs('home') ? 'is-active' : '' }}"><x-icon name="home" :size="22" /><span>Home</span></a>
    <a href="{{ route('products.index') }}" class="mbar__btn {{ request()->routeIs('products.*') ? 'is-active' : '' }}"><x-icon name="grid" :size="22" /><span>Products</span></a>
    @if ($wa)
        <a href="{{ $wa }}" class="mbar__btn mbar__btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click" data-wa-global><x-icon name="whatsapp" :size="22" /><span>WhatsApp</span></a>
    @endif
    @if ($settings->telUrl())
        <a href="{{ $settings->telUrl() }}" class="mbar__btn" data-track="call_click"><x-icon name="phone" :size="22" /><span>Call Now</span></a>
    @endif
    @if ($settings->get('show_business_inquiry', '1') === '1')
        <button type="button" class="mbar__btn" data-open-dialog="business-inquiry"><x-icon name="mail" :size="22" /><span>Inquiry</span></button>
    @endif
</nav>
