@extends('site.account.layout')

@section('title', 'Quotations — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Quotations</h1>
    <section class="acct-card">
        @forelse ($quotes as $quote)
            <a href="{{ $quote->publicUrl() }}" class="acct-row" target="_blank" rel="noopener">
                <span class="acct-row__main"><strong>{{ $quote->number }}</strong><small>{{ $quote->created_at->format('j M Y') }}@if ($quote->valid_until) · valid until {{ $quote->valid_until->format('j M Y') }}@endif</small></span>
                <span class="pill">{{ ucfirst($quote->status) }}</span>
            </a>
        @empty
            <p class="muted">No quotations yet. When our team sends you a quotation it appears here, with a link to view, download and accept it.</p>
        @endforelse
        {{ $quotes->links('partials.pagination-site') }}
    </section>
@endsection
