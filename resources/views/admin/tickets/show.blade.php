@extends('layouts.admin')

@section('title', 'Ticket '.$ticket->reference)

@section('content')
    @php
        $canWork = auth()->user()->canWorkLeads();
    @endphp
    <p class="back"><a href="{{ route('admin.tickets.index') }}">← All tickets</a></p>

    <div class="lead-head card">
        <div>
            <div class="lead-head__tags">
                <span class="ref">{{ $ticket->reference }}</span>
                <span class="pill pill--tk-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                <span class="muted">{{ \App\Models\Ticket::CATEGORIES[$ticket->category] ?? '' }} · opened {{ $ticket->created_at->format('d M Y, h:i A') }}</span>
            </div>
            <h2 class="lead-head__name">{{ $ticket->subject }}</h2>
        </div>
    </div>

    <div class="lead-grid">
        <div class="lead-grid__main">
            <section class="card">
                <ul class="thread">
                    @foreach ($ticket->messages as $message)
                        <li class="thread__msg {{ $message->fromStaff() ? 'thread__msg--staff' : '' }}">
                            <p class="pre">{{ $message->body }}</p>
                            <small class="muted">{{ $message->fromStaff() ? ($message->user?->name ?? 'Team') : ($ticket->customer?->displayName() ?? 'Customer') }} · {{ $message->created_at->format('d M Y, h:i A') }}</small>
                        </li>
                    @endforeach
                </ul>
                @if ($canWork)
                    <form method="post" action="{{ route('admin.tickets.reply', $ticket) }}" class="note-form">
                        @csrf
                        <textarea name="body" rows="4" placeholder="Write your reply…" required maxlength="5000"></textarea>
                        <div class="form__actions">
                            <label class="check"><input type="checkbox" name="close" value="1"> Close the ticket with this reply</label>
                            <button class="btn btn--primary btn--sm" type="submit">Send reply</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        <aside class="lead-grid__side">
            @if ($canWork)
                <section class="card">
                    <h3 class="card__title">Status</h3>
                    <form method="post" action="{{ route('admin.tickets.update', $ticket) }}" class="form">
                        @csrf @method('put')
                        <label class="field"><span class="field__label">Status</span>
                            <select name="status">@foreach (\App\Models\Ticket::STATUSES as $key => $label)<option value="{{ $key }}" @selected($ticket->status === $key)>{{ $label }}</option>@endforeach</select>
                        </label>
                        <label class="field"><span class="field__label">Assigned to</span>
                            <select name="assigned_to"><option value="">Nobody</option>@foreach ($team as $member)<option value="{{ $member->id }}" @selected($ticket->assigned_to === $member->id)>{{ $member->name }}</option>@endforeach</select>
                        </label>
                        <button class="btn btn--outline btn--sm btn--block" type="submit">Save</button>
                    </form>
                </section>
            @endif
            @if ($ticket->customer)
                <section class="card">
                    <h3 class="card__title">Customer</h3>
                    <dl class="facts">
                        @foreach (['Name' => $ticket->customer->name, 'Company' => $ticket->customer->company, 'Phone' => $ticket->customer->phone, 'Email' => $ticket->customer->email, 'City' => $ticket->customer->city] as $label => $value)
                            @if ($value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endif
                        @endforeach
                    </dl>
                    <a href="{{ route('admin.customers.show', $ticket->customer) }}" class="btn btn--outline btn--sm btn--block">Customer profile</a>
                </section>
            @endif
        </aside>
    </div>
@endsection
