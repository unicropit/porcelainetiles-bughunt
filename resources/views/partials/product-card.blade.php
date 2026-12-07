{{-- B2B product card (requirements 18.3): image, name, key specification, Inquiry + WhatsApp. No cart. Same everywhere. --}}
@php
    $wa = $settings->productWhatsappUrl($product);
    $sizes = $product->relationLoaded('variants') ? $product->variants->pluck('label') : collect();
    $spec = collect([$product->formLabel(), $sizes->first() ? $sizes->first().($sizes->count() > 1 ? ' +'.($sizes->count() - 1).' more' : '') : null])->filter()->implode(' · ');
@endphp
<article class="card-p">
    <a href="{{ $product->url() }}" class="card-p__media" tabindex="-1" aria-hidden="true">
        <x-product-image :product="$product" />
        @if (!empty($badge))<span class="card-p__badge">{{ $badge }}</span>@elseif ($product->is_featured)<span class="card-p__badge">Popular</span>@endif
    </a>
    <div class="card-p__body">
        @if ($product->category)
            <a href="{{ $product->category->url() }}" class="card-p__cat">{{ $product->category->name }}</a>
        @endif
        <h3 class="card-p__name"><a href="{{ $product->url() }}">{{ $product->name }}</a></h3>
        @if ($spec)<p class="card-p__spec">{{ $spec }}</p>@endif
        <div class="card-p__actions">
            <a href="{{ route('contact', ['product' => $product->slug, 'type' => 'product']) }}#enquiry" class="btn btn--primary btn--sm" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-track="inquiry_click" data-product="{{ $product->id }}">Inquiry</a>
            @if ($wa)
                <a href="{{ $wa }}" class="btn btn--wa btn--sm btn--icon" target="_blank" rel="noopener" aria-label="Ask about {{ $product->name }} on WhatsApp" data-track="whatsapp_click" data-product="{{ $product->id }}">
                    <x-icon name="whatsapp" :size="18" />
                </a>
            @endif
        </div>
    </div>
</article>
