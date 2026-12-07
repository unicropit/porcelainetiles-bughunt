@extends('layouts.admin')

@section('title', 'Follow-ups')

@section('content')
    <div class="toolbar">
        <nav class="seg-tabs" aria-label="Whose follow-ups">
            <a href="{{ route('admin.followups.index') }}" class="{{ $mine ? 'is-active' : '' }}">Mine</a>
            <a href="{{ route('admin.followups.index', ['who' => 'all']) }}" class="{{ $mine ? '' : 'is-active' }}">Everyone</a>
        </nav>
        <p class="muted">Schedule follow-ups from any lead page. Reminder emails go out when the daily job runs (see README → Cron job).</p>
    </div>

    @foreach (['overdue' => ['Overdue', $overdue], 'today' => ['Today', $today], 'upcoming' => ['Upcoming', $upcoming]] as $key => [$label, $items])
        <section class="card card--flush fu-group fu-group--{{ $key }}">
            <div class="card__head card__head--pad"><h3>{{ $label }}</h3><span class="pill {{ $key === 'overdue' && $items->count() ? 'pill--off' : '' }}">{{ $items->count() }}</span></div>
            @include('admin.followups.list', ['items' => $items])
        </section>
    @endforeach

    @if ($done->isNotEmpty())
        <section class="card card--flush fu-group">
            <div class="card__head card__head--pad"><h3>Recently done</h3></div>
            <table class="table">
                <tbody>
                    @foreach ($done as $f)
                        <tr><td data-label="Done">{{ $f->done_at->format('d M, h:i A') }}</td><td data-label="Lead">@if ($f->lead)<a href="{{ route('admin.leads.show', $f->lead) }}" class="ref">{{ $f->lead->reference }}</a> {{ $f->lead->name }}@endif</td><td data-label="Outcome">{{ $f->outcome ?: '—' }}</td><td data-label="By">{{ $f->user?->name }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
@endsection
