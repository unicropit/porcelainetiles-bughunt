@extends('site.account.layout')

@section('title', 'My inquiries — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">My inquiries</h1>
    <section class="acct-card">
        @forelse ($inquiries as $lead)
            @include('site.account.partials.inquiry-row', ['lead' => $lead])
        @empty
            <p class="muted">No inquiries yet.</p>
        @endforelse
        {{ $inquiries->links('partials.pagination-site') }}
    </section>
@endsection
