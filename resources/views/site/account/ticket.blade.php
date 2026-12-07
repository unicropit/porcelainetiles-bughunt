@extends('site.account.layout')

@section('title', 'Ticket '.$ticket->reference.' — '.$settings->get('site_name'))

@section('account')
    <a href="{{ route('account.tickets') }}" class="link-arrow acct__back">← All tickets</a>
    <h1 class="acct__title">{{ $ticket->subject }} <span class="pill">{{ $ticket->statusLabel() }}</span></h1>
    <p class="muted">{{ $ticket->reference }} · {{ \App\Models\Ticket::CATEGORIES[$ticket->category] ?? 'General' }} · opened {{ $ticket->created_at->format('j M Y') }}</p>
    <section class="acct-card">
        <div class="thread">
            @foreach ($ticket->messages as $message)
                <div class="acct-msg {{ $message->fromStaff() ? 'acct-msg--them' : 'acct-msg--me' }}">
                    <strong>{{ $message->fromStaff() ? ($message->user?->name ?? 'Support team') : 'You' }} <small>{{ $message->created_at->format('j M, g:i a') }}</small></strong>
                    {!! nl2br(e($message->body)) !!}
                </div>
            @endforeach
        </div>
        <form method="post" action="{{ route('account.ticket.reply', $ticket) }}" class="acct-form">
            @csrf
            <div class="f"><label for="rbody">Reply</label><textarea id="rbody" name="body" rows="3" maxlength="5000" required></textarea>@error('body')<p class="f__err">{{ $message }}</p>@enderror</div>
            <label class="check-inline"><input type="checkbox" name="close" value="1"> My issue is solved — close the ticket</label>
            <button class="btn btn--primary" type="submit">Send reply</button>
        </form>
    </section>
@endsection
