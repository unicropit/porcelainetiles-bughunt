{{-- Long product page sections. $s = App\Support\ProductSections --}}
@php
    $features = $s->items('feature', 3);
    $steps = $s->items('step', 5);
    $timeline = $s->items('ug_step', 5);
    $ugStats = $s->stats('ug_stat', 4);
    $stages = $s->items('dpb_card', 6);
    $benefits = $s->items('kb_card', 6);
    $useSteps = $s->items('ud_step', 4);
    $ideal = $s->idealFor();
    $benefitIcons = ['drop', 'shield', 'layers', 'spark', 'home', 'truck'];
    $sciImage = $s->image('science_image');
    $sciFallback = $sciImage ? null : ($gallery[1]['url'] ?? $gallery[0]['url'] ?? null);
    $ugImage = $s->image('ug_image') ?: ($gallery[0]['url'] ?? null);
    $annotations = array_filter(['top' => $s->get('ug_annotation_top'), 'right' => $s->get('ug_annotation_right'), 'left' => $s->get('ug_annotation_left'), 'bottom' => $s->get('ug_annotation_bottom')]);
    $enquireUrl = route('contact', ['product' => $product->slug, 'type' => 'product']).'#enquiry';
@endphp

@if ($s->get('ingredient_desc') || $features || $steps)
    <section class="psec" id="how-it-works">
        <div class="wrap">
            <header class="psec__head">
                @if ($s->get('section_badge'))<span class="psec__badge">{{ $s->get('section_badge') }}</span>@endif
                <h2 class="psec__title">{{ $s->get('section_title') ?: 'How '.$product->name.' works' }}</h2>
                @if ($s->get('section_subtitle'))<p class="psec__lead">{{ $s->get('section_subtitle') }}</p>@endif
            </header>

            @if ($s->get('ingredient_desc') || $features)
                <div class="spot">
                    <div class="spot__text">
                        @if ($s->get('ingredient_name'))<h3 class="spot__name">{{ $s->get('ingredient_name') }}</h3>@endif
                        @if ($s->get('ingredient_desc'))<p>{!! nl2br(e($s->get('ingredient_desc'))) !!}</p>@endif
                        @if ($features)
                            <ul class="spot__features">
                                @foreach ($features as $f)
                                    <li>
                                        <span class="spot__tick"><x-icon name="check" :size="16" /></span>
                                        <div><h4>{{ $f['title'] }}</h4>@if ($f['desc'])<p>{{ $f['desc'] }}</p>@endif</div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <figure class="spot__visual {{ $sciImage ? '' : ($sciFallback ? 'spot__visual--photo' : 'spot__visual--plain') }}">
                        @if ($sciImage || $sciFallback)
                            <img src="{{ $sciImage ?: $sciFallback }}" alt="{{ $s->get('image_caption') ?: $product->name }}" loading="lazy" decoding="async">
                        @else
                            <span class="spot__emblem"><x-icon name="grid" :size="56" /></span>
                        @endif
                        @if ($s->get('image_caption'))
                            <figcaption><strong>{{ $s->get('image_caption') }}</strong>@if ($s->get('image_subcaption'))<span>{{ $s->get('image_subcaption') }}</span>@endif</figcaption>
                        @endif
                    </figure>
                </div>
            @endif

            @if ($steps)
                <h3 class="psec__sub">{{ $s->get('process_title') ?: 'Step by step' }}</h3>
                <ol class="steps steps--{{ count($steps) }}">
                    @foreach ($steps as $step)
                        <li class="steps__item">
                            <span class="steps__n">{{ $loop->iteration }}</span>
                            <h4>{{ $step['title'] }}</h4>
                            @if ($step['desc'])<p>{{ $step['desc'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
@endif

@if ($timeline || $ugStats)
    <section class="psec psec--dark" id="in-the-field">
        <div class="wrap">
            <header class="psec__head">
                @if ($s->get('ug_section_badge'))<span class="psec__badge psec__badge--lime">{{ $s->get('ug_section_badge') }}</span>@endif
                <h2 class="psec__title">{{ $s->get('ug_section_title') ?: $product->name.' in use' }}</h2>
                @if ($s->get('ug_section_subtitle'))<p class="psec__lead">{{ $s->get('ug_section_subtitle') }}</p>@endif
            </header>

            <div class="field">
                <figure class="field__visual">
                    @if ($ugImage)<img src="{{ $ugImage }}" alt="{{ $product->name }} installed" loading="lazy" decoding="async">@endif
                    @foreach ($annotations as $pos => $text)
                        <span class="field__note field__note--{{ $pos }}">{{ $text }}</span>
                    @endforeach
                </figure>

                @if ($timeline)
                    <div class="field__panel">
                        <h3>{{ $s->get('ug_panel_title') ?: 'The complete process' }}</h3>
                        <ol class="timeline">
                            @foreach ($timeline as $step)
                                <li class="{{ $loop->last ? 'is-final' : '' }}">
                                    <h4>{{ $step['title'] }} @if ($step['badge'])<span class="timeline__tag">{{ $step['badge'] }}</span>@endif</h4>
                                    @if ($step['desc'])<p>{{ $step['desc'] }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>

            @if ($ugStats)
                <dl class="statbar">
                    @foreach ($ugStats as $stat)
                        <div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>
@endif

@if ($stages || $s->get('kib_title'))
    <section class="psec" id="stages">
        <div class="wrap">
            @if ($stages)
                <header class="psec__head">
                    <h2 class="psec__title">{{ $s->get('dpb_section_title') ?: 'Stage by stage' }}</h2>
                    @if ($s->get('dpb_section_subtitle'))<p class="psec__lead">{{ $s->get('dpb_section_subtitle') }}</p>@endif
                </header>
                <div class="stages">
                    @foreach ($stages as $card)
                        <article class="stage stage--{{ $loop->iteration }}">
                            @if ($card['label'])<span class="stage__label">{{ $card['label'] }}</span>@endif
                            @if ($card['title'])<h3>{{ $card['title'] }}</h3>@endif
                            @if ($card['desc'])<p>{{ $card['desc'] }}</p>@endif
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($s->get('kib_title') || $s->get('kib_desc'))
                <aside class="insight">
                    <div>
                        @if ($s->get('kib_title'))<h3>{{ $s->get('kib_title') }}</h3>@endif
                        @if ($s->get('kib_desc'))<p>{{ $s->get('kib_desc') }}</p>@endif
                    </div>
                    <a href="{{ $enquireUrl }}" class="btn btn--lime" data-inquiry="{{ $product->id }}" data-name="{{ $product->name }}" data-track="inquiry_click" data-product="{{ $product->id }}">{{ $s->get('kib_btn_text') ?: 'Get '.$product->name.' now' }} <x-icon name="arrow-right" :size="16" /></a>
                </aside>
            @endif
        </div>
    </section>
@endif

@if ($benefits)
    <section class="psec psec--cream" id="benefits">
        <div class="wrap">
            <header class="psec__head psec__head--center">
                @if ($s->get('kb_section_badge'))<span class="psec__badge">{{ $s->get('kb_section_badge') }}</span>@endif
                <h2 class="psec__title">{{ $s->get('kb_section_title') ?: 'Key benefits' }}</h2>
            </header>
            <div class="benefits">
                @foreach ($benefits as $card)
                    <article class="benefit">
                        <span class="benefit__icon"><x-icon :name="$benefitIcons[($loop->index) % 6]" :size="24" /></span>
                        <h3>{{ $card['title'] }}</h3>
                        @if ($card['desc'])<p>{{ $card['desc'] }}</p>@endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if ($useSteps || $s->get('ud_dosage_value'))
    <section class="psec" id="usage">
        <div class="wrap usage">
            <div class="usage__side">
                @if ($s->get('ud_dosage_value'))
                    <div class="dose">
                        <span class="dose__badge">{{ $s->get('ud_dosage_badge') ?: 'Coverage per box' }}</span>
                        <p class="dose__value">{{ $s->get('ud_dosage_value') }}@if ($s->get('ud_dosage_unit'))<small> {{ $s->get('ud_dosage_unit') }}</small>@endif</p>
                        @if ($s->get('ud_dosage_sublabel'))<p class="dose__per">{{ $s->get('ud_dosage_sublabel') }}</p>@endif
                    </div>
                @endif
                @if ($s->get('ud_protip_text'))
                    <div class="protip">
                        <h3><x-icon name="spark" :size="18" /> Pro tip</h3>
                        <p>{{ $s->get('ud_protip_text') }}</p>
                    </div>
                @endif
            </div>
            <div class="usage__main">
                @if ($s->get('ud_section_badge'))<span class="psec__badge">{{ $s->get('ud_section_badge') }}</span>@endif
                <h2 class="psec__title">{{ $s->get('ud_section_title') ?: 'How to install '.$product->name }}</h2>
                @if ($useSteps)
                    <ol class="usteps">
                        @foreach ($useSteps as $step)
                            <li><span class="usteps__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $step['title'] }}</h3>@if ($step['desc'])<p>{{ $step['desc'] }}</p>@endif</div></li>
                        @endforeach
                    </ol>
                @endif
                @if ($ideal)
                    <div class="ideal"><h3>Ideal for</h3><div class="ideal__tags">@foreach ($ideal as $tag)<span class="chip chip--line">{{ $tag }}</span>@endforeach</div></div>
                @endif
                <p class="muted usage__note"><em>Use a polymer-modified tile adhesive and follow the technical data sheet for the tile you choose.</em></p>
            </div>
        </div>
    </section>
@endif
