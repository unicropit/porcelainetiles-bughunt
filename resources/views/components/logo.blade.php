{{-- Logo from Admin → Settings → Brand (requirements 1.5, 9): main logo, light version for dark backgrounds,
     square icon on small phones. Falls back to the tile mark + site name. --}}
@props(['light' => false])
@php
    $logo = $light ? ($settings->assetUrl('logo_light') ?? null) : $settings->assetUrl('logo');
    $square = $light ? null : $settings->assetUrl('logo_square');
@endphp
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'brand'.($light ? ' brand--light' : '')]) }} aria-label="{{ $settings->get('site_name') }} — home">
    @if ($logo)
        <picture>
            @if ($square)<source media="(max-width: 420px)" srcset="{{ $square }}">@endif
            <img src="{{ $logo }}" alt="{{ $settings->get('site_name') }}" class="brand__img {{ $square ? 'brand__img--sq' : '' }}" height="48">
        </picture>
    @else
        <svg class="brand__mark" viewBox="0 0 40 40" aria-hidden="true">
            <rect width="40" height="40" rx="11" fill="{{ $light ? '#ffffff' : '#111111' }}"/>
            <rect x="9" y="9" width="10" height="10" rx="1.5" fill="{{ $light ? '#111111' : '#ffffff' }}"/><rect x="21" y="9" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="9" y="21" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="21" y="21" width="10" height="10" rx="1.5" fill="{{ $light ? '#111111' : '#ffffff' }}"/>
        </svg>
        <span class="brand__text">
            <b>{{ $settings->get('site_name') }}</b>
            @if ($settings->get('tagline'))<small>{{ $settings->get('tagline') }}</small>@endif
        </span>
    @endif
</a>
