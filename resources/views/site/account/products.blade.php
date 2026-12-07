@extends('site.account.layout')

@section('title', 'Products — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Products</h1>
    <form method="get" class="catalog__search acct__search" role="search">
        <x-icon name="search" :size="18" />
        <label class="sr-only" for="acct-q">Search tiles</label>
        <input id="acct-q" type="search" name="q" value="{{ $term }}" placeholder="Search designs, sizes, finishes…">
    </form>
    <div class="product-grid product-grid--3">
        @foreach ($products as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
    {{ $products->links('partials.pagination-site') }}
@endsection
