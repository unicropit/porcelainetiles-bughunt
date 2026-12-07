@extends('layouts.site')

@section('title', 'Contact us — '.$settings->get('site_name'))
@section('description', 'Contact '.$settings->get('site_name').', porcelain tile manufacturer in Morbi: product enquiries, bulk and project quotes, dealership and export.')

@section('content')
    @php
        $wa = $product ? $settings->productWhatsappUrl($product) : $settings->whatsappUrl();
        $map = $settings->get('map_embed_url');
    @endphp
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" /><span aria-current="page">Contact</span>
            </nav>
            <h1 class="page-hero__title">Contact us</h1>
            <p class="page-hero__lead">Tile enquiries, project and bulk quotes, dealership and distribution — we're happy to help.</p>
        </div>
    </section>

    <section class="section">
        <div class="wrap contact-grid">
            <div class="contact-tiles">
                @if ($settings->get('phone_primary'))
                    <a class="tile" href="{{ $settings->telUrl() }}" data-track="call_click">
                        <span class="tile__icon"><x-icon name="phone" /></span>
                        <span><small>Call us</small><strong>{{ $settings->get('phone_primary') }}</strong>
                            @if ($settings->get('phone_secondary'))<em>{{ $settings->get('phone_secondary') }}</em>@endif</span>
                    </a>
                @endif
                @if ($wa)
                    <a class="tile tile--wa" href="{{ $wa }}" target="_blank" rel="noopener" data-track="whatsapp_click">
                        <span class="tile__icon"><x-icon name="whatsapp" /></span>
                        <span><small>WhatsApp</small><strong>Chat with sales</strong></span>
                    </a>
                @endif
                @if ($settings->get('email_sales'))
                    <a class="tile" href="mailto:{{ $settings->get('email_sales') }}" data-track="email_click">
                        <span class="tile__icon"><x-icon name="mail" /></span>
                        <span><small>Email</small><strong>{{ $settings->get('email_sales') }}</strong>
                            @if ($settings->get('email_support'))<em>{{ $settings->get('email_support') }}</em>@endif</span>
                    </a>
                @endif
                @if ($settings->get('address'))
                    <div class="tile">
                        <span class="tile__icon"><x-icon name="map-pin" /></span>
                        <span><small>Address</small><strong class="tile__addr">{!! nl2br(e($settings->get('address'))) !!}</strong></span>
                    </div>
                @endif
                @if ($settings->get('business_hours'))
                    <div class="tile">
                        <span class="tile__icon"><x-icon name="clock" /></span>
                        <span><small>Business hours</small><strong>{{ $settings->get('business_hours') }}</strong></span>
                    </div>
                @endif
            </div>

            <div class="contact-card contact-card--form" id="enquiry">
                @if ($product)
                    <a href="{{ $product->url() }}" class="enquiry-for">
                        <x-product-image :product="$product" />
                        <span><small>Enquiry for</small><strong>{{ $product->name }}</strong></span>
                    </a>
                @endif
                <h2>Send an enquiry</h2>
                <p>Tell us what you need and our sales team will reply with pricing and availability.</p>

                @if (session('form_ok.form') === 'contact')
                    <p class="form-done" role="status"><x-icon name="check" :size="18" /> {{ session('form_ok.message') }} @if (session('form_ok.reference'))Reference: {{ session('form_ok.reference') }}.@endif</p>
                @endif
                <form method="post" action="{{ route('lead.enquiry') }}" class="lead-form" novalidate data-lead-form="contact" data-ajax-form="contact">
                    @csrf
                    <x-form-guard />
                    @if ($product)<input type="hidden" name="product_id" value="{{ $product->id }}">@endif

                    @php($type = old('type', request('type', $product ? 'product' : 'contact')))
                    <fieldset class="f f--full">
                        <legend>I'm interested in</legend>
                        <div class="seg">
                            @foreach (['contact' => 'General enquiry', 'product' => 'Tile information', 'bulk' => 'Project / bulk order', 'dealer' => 'Dealership / distribution'] as $value => $label)
                                <label class="seg__opt"><input type="radio" name="type" value="{{ $value }}" @checked($type === $value)><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>

                    @include('partials.contact-fields')

                    <div class="f">
                        <label for="f-message">Your message <em>(optional)</em></label>
                        <textarea id="f-message" name="message" rows="4" maxlength="3000" placeholder="Designs, sizes, quantity in sq m, delivery city…">{{ old('message', $product ? 'I would like price and availability for '.$product->name.'.' : '') }}</textarea>
                        <p class="f__err" data-error-for="message">@error('message'){{ $message }}@enderror</p>
                    </div>
                    <button class="btn btn--primary btn--block btn--lg" type="submit" data-track="enquiry_submit">Send enquiry</button>
                    <p class="form-done" data-form-done hidden role="status"></p>
                    <p class="form-note">By sending, you agree to be contacted about this enquiry — see our <a href="{{ route('page', 'privacy-policy') }}">privacy policy</a>.</p>
                </form>

                @if ($wa || $settings->telUrl())
                    <div class="or-line"><span>or reach us instantly</span></div>
                    <div class="contact-card__row">
                        @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener" data-track="whatsapp_click"><x-icon name="whatsapp" /> WhatsApp</a>@endif
                        @if ($settings->telUrl())<a href="{{ $settings->telUrl() }}" class="btn btn--outline" data-track="call_click"><x-icon name="phone" /> Call</a>@endif
                    </div>
                @endif
            </div>
        </div>

        @if ($map)
            <div class="wrap">
                <div class="map">
                    <iframe src="{{ $map }}" title="Our location on Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        @endif
    </section>
@endsection
