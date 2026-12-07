@extends('layouts.site')

@section('title', 'Unsubscribed — '.$settings->get('site_name'))
@section('noindex', '1')

@section('content')
    <section class="section">
        <div class="wrap auth-box">
            <h1 class="section__title">You're unsubscribed</h1>
            <p class="prose-lead">We won't send you offer and price-update emails any more. You'll still get replies to your own inquiries.</p>
            <a href="{{ route('home') }}" class="btn btn--primary">Back to the website</a>
        </div>
    </section>
@endsection
