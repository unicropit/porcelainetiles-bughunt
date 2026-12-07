{{-- Named product section (requirements 4): a row with arrows on desktop, a one-card swipe carousel on phones. --}}
@if ($products->isNotEmpty())
    <section class="section {{ $class ?? '' }}" id="{{ $id }}">
        <div class="wrap">
            <div class="section__head">
                <div>
                    <span class="kicker">{{ $kicker }}</span>
                    <h2 class="section__title">{{ $title }}</h2>
                </div>
                <div class="prow__head-actions">
                    <button type="button" class="icon-btn prow__arrow" data-row-prev aria-label="Scroll left"><x-icon name="chevron-right" :size="18" class="flip" /></button>
                    <button type="button" class="icon-btn prow__arrow" data-row-next aria-label="Scroll right"><x-icon name="chevron-right" :size="18" /></button>
                    <a href="{{ $link ?? route('products.index') }}" class="link-arrow">View all <x-icon name="arrow-right" :size="16" /></a>
                </div>
            </div>
            <div class="prow" data-row>
                <div class="prow__track" data-row-track>
                    @foreach ($products as $product)
                        <div class="prow__item">@include('partials.product-card', ['product' => $product, 'badge' => $badge ?? null])</div>
                    @endforeach
                </div>
                <div class="prow__dots" aria-hidden="true">@foreach ($products as $i => $p)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endforeach</div>
            </div>
        </div>
    </section>
@endif
