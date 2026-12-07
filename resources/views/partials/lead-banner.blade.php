{{-- Top "get offers" strip (requirements 2). One mobile-or-email field that also registers / signs the visitor in.
     Hidden on excluded pages and, after any contact submission, on every page (cookie + account). --}}
@php($ok = session('form_ok'))
<div class="lead-banner" id="banner" data-lead-banner role="region" aria-label="Get offers">
    <div class="wrap lead-banner__inner">
        <p class="lead-banner__msg"><x-icon name="spark" :size="16" /> {{ $settings->get('lead_banner_text', 'Submit your contact details to get exclusive offers and factory price updates from us.') }}</p>
        @if ($ok && $ok['form'] === 'banner')
            <p class="lead-banner__done" role="status"><x-icon name="check" :size="16" /> {{ $ok['message'] }}</p>
        @else
            <form method="post" action="{{ route('lead.banner') }}" class="lead-banner__form" data-ajax-form="banner" novalidate>
                @csrf
                <x-form-guard />
                <input type="hidden" name="page" value="{{ '/'.ltrim(request()->path(), '/') }}">
                @isset($campaign)<input type="hidden" name="campaign_id" value="{{ $campaign->id }}">@endisset
                <x-contact-field id="lb-contact" hide-label placeholder="Mobile number or email" class="idf--compact" />
                <button class="btn btn--light btn--sm" type="submit" data-track="banner_submit">Get offers</button>
                <p class="form-done" data-form-done hidden role="status"></p>
            </form>
            <button type="button" class="lead-banner__x" aria-label="Hide this message" data-lead-banner-close><x-icon name="x" :size="16" /></button>
        @endif
    </div>
</div>
