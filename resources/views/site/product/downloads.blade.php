{{-- MSDS / COA / brochure cards from the old site, plus documents uploaded in Admin → Products --}}
@php
    $cards = $s->downloads();
    $docs = $product->documents;
@endphp
@if ($cards || $docs->isNotEmpty())
    <section class="psec psec--cream" id="downloads">
        <div class="wrap">
            <header class="psec__head psec__head--center">
                <span class="psec__badge">{{ $s->get('dl_section_badge') ?: 'Product resources' }}</span>
                <h2 class="psec__title">{{ $s->get('dl_section_title') ?: 'Downloads & documentation' }}</h2>
                @if ($s->get('dl_section_subtitle'))<p class="psec__lead">{{ $s->get('dl_section_subtitle') }}</p>@endif
            </header>
            <div class="dls">
                @foreach ($docs as $doc)
                    <article class="dl">
                        <span class="dl__icon"><x-icon name="file" :size="24" /></span>
                        <h3>{{ $doc->title }}</h3>
                        <p>{{ $doc->typeLabel() }} · PDF</p>
                        <a href="{{ $doc->url() }}" class="btn btn--primary btn--sm" target="_blank" rel="noopener" data-track="document_download" data-product="{{ $product->id }}">Download</a>
                    </article>
                @endforeach
                @foreach ($cards as $card)
                    <article class="dl">
                        <span class="dl__icon"><x-icon name="file" :size="24" /></span>
                        <h3>{{ $card['title'] }}</h3>
                        @if ($card['desc'])<p>{{ $card['desc'] }}</p>@endif
                        @if ($card['url'])
                            <a href="{{ $card['url'] }}" class="btn btn--primary btn--sm" target="_blank" rel="noopener nofollow" data-track="document_download" data-product="{{ $product->id }}">{{ $card['btn'] }}</a>
                        @else
                            <a href="{{ route('contact', ['product' => $product->slug, 'type' => 'product', 'document' => $card['title']]) }}#enquiry" class="btn btn--outline btn--sm" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-context="Document request: {{ $card['title'] }}" data-track="document_download" data-product="{{ $product->id }}">{{ $card['btn'] }}</a>
                        @endif
                    </article>
                @endforeach
            </div>
            <p class="dls__foot">{{ $s->get('dl_footer_text') ?: 'Need other documents or have questions?' }} <a href="{{ route('contact', ['product' => $product->slug]) }}#enquiry" class="link-arrow">Contact us <x-icon name="arrow-right" :size="14" /></a></p>
        </div>
    </section>
@endif
