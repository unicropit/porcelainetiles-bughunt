@extends('site.account.layout')

@section('title', 'Support tickets — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Support tickets</h1>
    <section class="acct-card">
        <h2>New ticket</h2>
        <form method="post" action="{{ route('account.tickets.store') }}" class="acct-form">
            @csrf
            <div class="acct-form__grid">
                <div class="f"><label for="subject">Subject</label><input id="subject" name="subject" maxlength="190" required value="{{ old('subject') }}">@error('subject')<p class="f__err">{{ $message }}</p>@enderror</div>
                <div class="f"><label for="category">Topic</label>
                    <select id="category" name="category">@foreach (\App\Models\Ticket::CATEGORIES as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach</select>
                </div>
            </div>
            <div class="f"><label for="tbody">Details</label><textarea id="tbody" name="body" rows="4" maxlength="5000" required placeholder="Order / invoice number, what happened, photos can be sent on WhatsApp">{{ old('body') }}</textarea>@error('body')<p class="f__err">{{ $message }}</p>@enderror</div>
            <button class="btn btn--primary" type="submit">Create ticket</button>
        </form>
    </section>

    <section class="acct-card">
        <h2>My tickets</h2>
        @forelse ($tickets as $ticket)
            <a href="{{ route('account.ticket', $ticket) }}" class="acct-row">
                <span class="acct-row__main"><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->reference }} · {{ \App\Models\Ticket::CATEGORIES[$ticket->category] ?? 'General' }} · updated {{ $ticket->updated_at->diffForHumans() }}</small></span>
                <span class="pill {{ $ticket->status === 'answered' ? 'pill--new' : '' }}">{{ $ticket->statusLabel() }}</span>
            </a>
        @empty
            <p class="muted">No tickets yet.</p>
        @endforelse
        {{ $tickets->links('partials.pagination-site') }}
    </section>
@endsection
