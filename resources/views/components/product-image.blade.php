@props(['product', 'src' => null, 'eager' => false])
@php($url = $src ?? $product->imageUrl())
@if ($url)
    <img src="{{ $url }}" alt="{{ $product->name }}" {{ $attributes->merge(['class' => 'pimg']) }} @unless ($eager) loading="lazy" @endunless decoding="async">
@else
    {{-- Branded placeholder until a photo is uploaded --}}
    <div {{ $attributes->merge(['class' => 'pimg pimg--ph']) }} role="img" aria-label="{{ $product->name }}">
        <svg viewBox="0 0 120 120" aria-hidden="true" class="pimg__pack">
            <rect x="22" y="22" width="37" height="37" rx="3" fill="#282828"/>
            <rect x="61" y="22" width="37" height="37" rx="3" fill="#787878"/>
            <rect x="22" y="61" width="37" height="37" rx="3" fill="#787878"/>
            <rect x="61" y="61" width="37" height="37" rx="3" fill="#282828"/>
        </svg>
        <span class="pimg__icon"><x-icon :name="$product->category?->icon ?? 'grid'" :size="22" /></span>
        <span class="pimg__name">{{ \Illuminate\Support\Str::limit($product->name, 28) }}</span>
    </div>
@endif
