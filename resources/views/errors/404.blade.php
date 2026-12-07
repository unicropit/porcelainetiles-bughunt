@extends('layouts.site')

@section('title', 'Page not found — '.$settings->get('site_name'))

@section('content')
    <section class="section">
        <div class="wrap empty-state">
            <span class="empty-state__code">404</span>
            <h1>We couldn't find that page</h1>
            <p>It may have moved while we rebuild the website. Try the product range or get in touch.</p>
            <div class="hero__actions hero__actions--center">
                <a href="{{ route('products.index') }}" class="btn btn--primary">Browse products</a>
                <a href="{{ route('contact') }}" class="btn btn--outline">Contact us</a>
            </div>
        </div>
    </section>
@endsection
