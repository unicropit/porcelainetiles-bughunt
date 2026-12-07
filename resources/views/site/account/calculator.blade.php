@extends('site.account.layout')

@section('title', 'Tile requirement calculator — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Tile requirement calculator</h1>
    <p class="muted">Work out how many tiles and boxes you need for a room or project, then send it to us as an inquiry for an exact quote.</p>
    @include('partials.tile-calculator', ['products' => $products, 'sendable' => true])
@endsection
