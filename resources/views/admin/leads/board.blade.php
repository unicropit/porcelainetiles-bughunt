@extends('layouts.admin')

@section('title', 'Pipeline')

@section('content')
    <div class="toolbar">
        <nav class="seg-tabs" aria-label="Pipeline view">
            <a href="{{ route('admin.leads.board') }}" class="{{ request('mine') ? '' : 'is-active' }}">Everyone</a>
            <a href="{{ route('admin.leads.board', ['mine' => 1]) }}" class="{{ request('mine') ? 'is-active' : '' }}">Assigned to me</a>
        </nav>
        <p class="muted">Move a lead with the status menu on its card. Won and lost show the last 30 days.</p>
    </div>

    <div class="board">
        @foreach ($columns as $status => $leads)
            <section class="board__col board__col--{{ $status }}">
                <header class="board__head"><h3>{{ \App\Models\Lead::STATUSES[$status] }}</h3><span class="pill">{{ $leads->count() }}</span></header>
                @forelse ($leads as $lead)
                    <article class="bcard">
                        <div class="bcard__top">
                            <a href="{{ route('admin.leads.show', $lead) }}"><strong>{{ $lead->name }}</strong></a>
                            @if ($lead->customer)<span class="temp temp--{{ $lead->customer->temperature() }}" title="Lead score {{ $lead->customer->score }}">{{ $lead->customer->score }}</span>@endif
                        </div>
                        <small class="muted">{{ $lead->typeLabel() }} · {{ $lead->created_at->diffForHumans() }}</small>
                        @if ($lead->items->isNotEmpty())<p class="bcard__items">{{ \Illuminate\Support\Str::limit($lead->items->pluck('product_name')->implode(', '), 70) }}</p>@endif
                        @php($next = $lead->followUps->whereNull('done_at')->first())
                        @if ($next)<small class="bcard__fu {{ $next->isOverdue() ? 'is-overdue' : '' }}"><x-icon name="clock" :size="12" /> {{ $next->channelLabel() }} {{ $next->due_at->diffForHumans() }}</small>@endif
                        @if ($lead->assignee)<small class="muted">→ {{ $lead->assignee->name }}</small>@endif
                        @if (in_array(auth()->user()->role, ['admin', 'sales'], true))
                            <form method="post" action="{{ route('admin.leads.update', $lead) }}" class="bcard__move">
                                @csrf @method('put')
                                <input type="hidden" name="assigned_to" value="{{ $lead->assigned_to }}">
                                <select name="status" aria-label="Move {{ $lead->name }}" data-autosubmit>
                                    @foreach (\App\Models\Lead::STATUSES as $k => $l)@continue($k === 'spam')<option value="{{ $k }}" @selected($lead->status === $k)>{{ $l }}</option>@endforeach
                                </select>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="muted board__empty">No leads.</p>
                @endforelse
            </section>
        @endforeach
    </div>
    <script>
        document.querySelectorAll('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
    </script>
@endsection
