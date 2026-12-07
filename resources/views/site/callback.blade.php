@extends('layouts.site')

@section('title', 'Request a callback — '.$settings->get('site_name'))
@section('description', 'Leave your mobile number and our tile experts will call you back about designs, prices, samples or dealership.')

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><x-icon name="chevron-right" :size="14" /><span aria-current="page">Request a callback</span></nav>
            <h1 class="page-hero__title">Request a callback</h1>
            <p class="page-hero__lead">Leave your number and our sales team will call you — usually within a few working hours.</p>
        </div>
    </section>
    <section class="section">
        <div class="wrap auth-box">
            <form method="post" action="{{ route('lead.callback') }}" class="auth-box__form" data-ajax-form="callback" novalidate>
                @csrf
                <x-form-guard />
                <x-contact-field id="cbpage-contact" autofocus />
                <div class="f"><label for="cbpage-name">Name <em>(optional)</em></label><input id="cbpage-name" name="name" maxlength="100" autocomplete="name"></div>
                <div class="f"><label for="cbpage-time">Best time to call</label>
                    <select id="cbpage-time" name="preferred_time">@foreach (['Any time', 'Morning (9–12)', 'Afternoon (12–4)', 'Evening (4–7)'] as $slot)<option>{{ $slot }}</option>@endforeach</select>
                </div>
                <button class="btn btn--primary btn--block" type="submit" data-track="callback_submit">Request a call back</button>
                <p class="form-done" data-form-done hidden role="status"></p>
            </form>
        </div>
    </section>
@endsection
