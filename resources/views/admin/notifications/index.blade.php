@extends('layouts.admin')

@section('title', 'Messages sent')

@section('content')
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Recipient or subject" aria-label="Search">
        <select name="channel" aria-label="Channel">
            <option value="">Email and WhatsApp</option>
            <option value="email" @selected(request('channel') === 'email')>Email</option>
            <option value="whatsapp" @selected(request('channel') === 'whatsapp')>WhatsApp</option>
        </select>
        <label class="check"><input type="checkbox" name="status" value="failed" @checked(request('status') === 'failed')> Failed only</label>
        <button class="btn btn--outline" type="submit">Filter</button>
    </form>
    @if ($failed)
        <div class="alert alert--err">{{ $failed }} {{ \Illuminate\Support\Str::plural('message', $failed) }} failed in the last 7 days. Check Settings → Email (SMTP) or Settings → WhatsApp API.</div>
    @endif
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>When</th><th>Channel</th><th>To</th><th>Subject / template</th><th>Why</th><th>Result</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td data-label="When">{{ $log->created_at?->format('d M, h:i A') }}</td>
                        <td data-label="Channel">{{ ucfirst($log->channel) }}</td>
                        <td data-label="To">{{ $log->recipient }}</td>
                        <td data-label="Subject">{{ \Illuminate\Support\Str::limit($log->subject, 70) }}</td>
                        <td data-label="Why" class="muted">{{ $log->event }}</td>
                        <td data-label="Result"><span class="pill {{ $log->status === 'failed' ? 'pill--off' : 'pill--ok' }}" @if ($log->error) title="{{ $log->error }}" @endif>{{ $log->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted empty">Nothing sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
