{{-- Spam protection (see App\Support\SpamGuard): honeypot, signed timestamp, JavaScript proof, optional Turnstile --}}
@php($guardToken = \App\Support\SpamGuard::token())
<div class="hp" aria-hidden="true">
    <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
</div>
<input type="hidden" name="_ts" value="{{ $guardToken }}">
<input type="hidden" name="_js" value="">
<input type="hidden" name="page_url" value="{{ url()->full() }}">
@if ($settings->get('turnstile_site_key') && $settings->get('turnstile_secret_key'))
    <div class="cf-turnstile" data-sitekey="{{ $settings->get('turnstile_site_key') }}" data-size="flexible" data-appearance="interaction-only"></div>
    @once
        @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush
    @endonce
@endif
@if (isset($errors) && $errors->has('form'))<p class="form-alert" role="alert">{{ $errors->first('form') }}</p>@endif
<small class="form-alert" data-qe-error="form" role="alert"></small>
