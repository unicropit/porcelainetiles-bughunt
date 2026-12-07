@extends('layouts.site')

@section('title', 'Log in or register — '.$settings->get('site_name'))
@section('noindex', '1')
@section('no_lead_banner', '1')

@section('content')
    <section class="section">
        <div class="wrap auth-box">
            <h1 class="section__title">Log in or register</h1>
            <p class="prose-lead">Enter your mobile number or email. New here? Your account is created straight away — no password needed.</p>
            <form method="post" action="{{ route('account.login.submit') }}" class="auth-box__form" novalidate>
                @csrf
                <x-form-guard />
                <x-contact-field id="login-contact" autofocus />
                <button class="btn btn--primary btn--block" type="submit">Continue</button>
            </form>
            <p class="muted auth-box__fine">Returning customers get a one-time code by email to open their account. We never sell your details. <a href="{{ route('page', 'privacy-policy') }}">Privacy policy</a></p>
        </div>
    </section>
@endsection
