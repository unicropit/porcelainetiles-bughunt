@php($social = $settings->socialLinks())
@php($topCities = rescue(fn () => \App\Models\City::footer()->get(), collect(), report: false))
<footer class="footer">
    <div class="wrap footer__grid">
        <div class="footer__brand">
            <x-logo light />
            <p>{{ \Illuminate\Support\Str::limit($settings->get('about_intro'), 180) }}</p>
            <form method="post" action="{{ route('lead.newsletter') }}" class="newsletter" data-ajax-form="newsletter" novalidate>
                @csrf
                <x-form-guard />
                <label for="nl-email">New designs &amp; price updates</label>
                <div class="newsletter__row">
                    <input id="nl-email" type="email" name="email" placeholder="Your email" required maxlength="190" autocomplete="email">
                    <button class="btn btn--light btn--sm" type="submit">Subscribe</button>
                </div>
                <p class="f__err" data-error-for="email">@error('email', 'newsletter'){{ $message }}@enderror</p>
                <p class="newsletter__ok form-done" data-form-done @unless (session('newsletter')) hidden @endunless role="status">{{ session('newsletter') }}</p>
            </form>
            @if ($social)
                <div class="social">
                    @foreach ($social as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}">
                            <x-icon :name="$network === 'x' ? 'x-social' : $network" :size="18" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <details class="footer__col" data-footer-col open>
            <summary class="footer__title">Products <x-icon name="chevron-down" :size="16" /></summary>
            <ul class="footer__links">
                @foreach ($categories->take(8) as $category)
                    <li><a href="{{ $category->url() }}">{{ $category['name'] }}</a></li>
                @endforeach
                <li><a href="{{ route('products.index') }}"><strong>All collections →</strong></a></li>
            </ul>
        </details>

        <details class="footer__col" data-footer-col open>
            <summary class="footer__title">Company <x-icon name="chevron-down" :size="16" /></summary>
            <ul class="footer__links">
                <li><a href="{{ route('page', 'about') }}">About us</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
                @if ($settings->get('show_business_inquiry', '1') === '1')
                    <li><button type="button" class="footer__linkbtn" data-open-dialog="business-inquiry">Request a quote / dealership</button></li>
                @endif
                <li><a href="{{ route('blog.index') }}">Blog</a></li>
                <li><a href="{{ \App\Support\CustomerSession::current(request()) ? route('account.dashboard') : route('account.login') }}">My account</a></li>
            </ul>
        </details>

        <details class="footer__col" data-footer-col open>
            <summary class="footer__title">Policies <x-icon name="chevron-down" :size="16" /></summary>
            <ul class="footer__links">
                <li><a href="{{ route('page', 'privacy-policy') }}">Privacy policy</a></li>
                <li><a href="{{ route('page', 'terms-conditions') }}">Terms &amp; conditions</a></li>
                @php($extraPages = rescue(fn () => \App\Models\Page::published()->whereIn('slug', ['shipping-policy', 'refund-returns'])->pluck('title', 'slug'), collect(), report: false))
                @foreach ($extraPages as $slug => $title)<li><a href="{{ route('page', $slug) }}">{{ $title }}</a></li>@endforeach
            </ul>
        </details>

        <details class="footer__col footer__col--contact" data-footer-col open>
            <summary class="footer__title">Get in touch <x-icon name="chevron-down" :size="16" /></summary>
            <ul class="footer__contact">
                @if ($settings->get('phone_primary'))
                    <li><x-icon name="phone" :size="18" /><a href="{{ $settings->telUrl() }}" data-track="call_click">{{ $settings->get('phone_primary') }}</a></li>
                @endif
                @if ($settings->get('whatsapp_number'))
                    <li><x-icon name="whatsapp" :size="18" /><a href="{{ $settings->whatsappUrl() }}" target="_blank" rel="noopener" data-track="whatsapp_click">WhatsApp us</a></li>
                @endif
                @if ($settings->get('email_sales'))
                    <li><x-icon name="mail" :size="18" /><a href="mailto:{{ $settings->get('email_sales') }}" data-track="email_click">{{ $settings->get('email_sales') }}</a></li>
                @endif
                @if ($settings->get('address'))
                    <li><x-icon name="map-pin" :size="18" /><span>{!! nl2br(e($settings->get('address'))) !!}</span></li>
                @endif
                @if ($settings->get('business_hours'))
                    <li><x-icon name="clock" :size="18" /><span>{{ $settings->get('business_hours') }}</span></li>
                @endif
            </ul>
        </details>
    </div>

    @if ($topCities->isNotEmpty())
        <div class="wrap footer__cities">
            <span>We supply across India:</span>
            @foreach ($topCities as $city)<a href="{{ $city->hubUrl() }}">{{ $city->name }}</a>@endforeach
        </div>
    @endif

    <div class="footer__bottom">
        <div class="wrap footer__bottom-inner">
            <span>© {{ date('Y') }} {{ rtrim($settings->get('site_name'), '.') }}. All rights reserved.@if ($settings->get('gst_number')) · GSTIN {{ $settings->get('gst_number') }}@endif</span>
            <span>B2B enquiries · No online payments</span>
        </div>
    </div>
</footer>
