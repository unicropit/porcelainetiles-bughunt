@extends('site.account.layout')

@section('title', 'Inquiry '.$lead->reference.' — '.$settings->get('site_name'))

@section('account')
    <a href="{{ route('account.inquiries') }}" class="link-arrow acct__back">← All inquiries</a>
    <h1 class="acct__title">Inquiry {{ $lead->reference }} <span class="pill">{{ \App\Models\Lead::STATUSES[$lead->status] ?? ucfirst($lead->status) }}</span></h1>
    <section class="acct-card">
        <dl class="acct-dl">
            <div><dt>Sent</dt><dd>{{ $lead->created_at->format('j M Y, g:i a') }}</dd></div>
            <div><dt>Type</dt><dd>{{ $lead->typeLabel() }}</dd></div>
            @foreach ($lead->items as $item)
                <div><dt>Product</dt><dd>@if ($item->product)<a href="{{ $item->product->url() }}">{{ $item->product_name }}</a>@else{{ $item->product_name }}@endif @if ($item->pack) · {{ $item->pack }}@endif @if ($item->quantity > 1) · {{ $item->quantity }} {{ $item->notes && str_contains($item->notes, 'Boxes') ? 'boxes' : '' }}@endif</dd></div>
            @endforeach
            @foreach ((array) data_get($lead->details, 'answers', []) as $label => $answer)
                @if (filled($answer))<div><dt>{{ $label }}</dt><dd>{{ $answer }}</dd></div>@endif
            @endforeach
        </dl>
        @if ($lead->message)<p class="acct-msg acct-msg--me"><strong>You</strong>{!! nl2br(e($lead->message)) !!}</p>@endif
    </section>

    <section class="acct-card">
        <h2>Messages</h2>
        <div class="thread">
            @forelse ($lead->messages as $message)
                <div class="acct-msg {{ $message->fromStaff() ? 'acct-msg--them' : 'acct-msg--me' }}">
                    <strong>{{ $message->fromStaff() ? ($message->user?->name ?? 'Sales team').' · '.$settings->get('site_name') : 'You' }} <small>{{ $message->created_at->format('j M, g:i a') }}</small></strong>
                    {!! nl2br(e($message->body)) !!}
                </div>
            @empty
                <p class="muted">Our team will reply here and by email. You can add details or questions below.</p>
            @endforelse
        </div>
        <form method="post" action="{{ route('account.inquiry.reply', $lead->reference) }}" class="acct-form">
            @csrf
            <div class="f">
                <label for="body">Your message</label>
                <textarea id="body" name="body" rows="3" maxlength="3000" required placeholder="Add quantity, delivery city, finish or any question…"></textarea>
                @error('body')<p class="f__err">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn--primary" type="submit">Send message</button>
        </form>
    </section>
@endsection
