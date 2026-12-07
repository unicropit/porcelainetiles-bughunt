@extends('layouts.site')

@section('title', 'Confirm it\'s you — '.$settings->get('site_name'))
@section('noindex', '1')
@section('no_lead_banner', '1')

@section('content')
    <section class="section">
        <div class="wrap auth-box">
            <h1 class="section__title">Confirm it's you</h1>
            @if (session('status'))<div class="notice notice--ok" role="status"><x-icon name="check" :size="18" /> <div>{{ session('status') }}</div></div>@endif
            @if ($emailMasked)
                <p class="prose-lead">We sent a 6-digit code to <strong>{{ $emailMasked }}</strong>. Enter it to open your account.</p>
                <form method="post" action="{{ route('account.verify.submit') }}" class="auth-box__form" novalidate>
                    @csrf
                    <div class="f">
                        <label for="code">Code</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
                        @error('code')<p class="f__err">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Open my account</button>
                </form>
                <form method="post" action="{{ route('account.verify.resend') }}">
                    @csrf
                    <button class="btn btn--outline btn--sm" type="submit">Send a new code</button>
                </form>
            @else
                <p class="prose-lead">For your security we confirm returning customers before showing account details. Your account has no email address yet, so message us and we'll send you a sign-in link.</p>
                @if ($wa)<a href="{{ $wa }}" class="btn btn--wa" target="_blank" rel="noopener"><x-icon name="whatsapp" :size="18" /> Ask for a sign-in link</a>@endif
            @endif
            <p class="muted auth-box__fine">Your enquiries are already saved — our team will contact you either way.</p>
        </div>
    </section>
@endsection
