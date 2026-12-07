@extends('layouts.admin')

@section('title', 'Security centre')

@section('content')
    @php
        $passed = collect($checks)->where('ok', true)->count();
        $found = $advisories['advisories'] ?? [];
    @endphp
    <div class="grid-2">
        <section class="card">
            <div class="card__head"><h3>Security checklist</h3><span class="pill {{ $passed === count($checks) ? 'pill--ok' : '' }}">{{ $passed }} / {{ count($checks) }}</span></div>
            <ul class="checklist">
                @foreach ($checks as $check)
                    <li class="{{ $check['ok'] ? 'is-ok' : 'is-todo' }}">
                        <span>{{ $check['ok'] ? '✓' : '!' }}</span>
                        <div><strong>{{ $check['label'] }}</strong>@unless ($check['ok'])<br><small class="muted">{{ $check['fix'] }}</small>@endunless</div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card">
            <div class="card__head">
                <h3>Package advisories</h3>
                <span class="pill {{ $advisories && ! $found ? 'pill--ok' : ($found ? 'pill--off' : '') }}">{{ ! $advisories ? 'Not checked' : ($found ? count($found).' found' : 'None known') }}</span>
            </div>
            <p class="muted">Installed PHP packages are checked daily against the public Packagist security database.@if ($advisories) Last check {{ \Illuminate\Support\Carbon::createFromTimestamp($advisories['checked_at'])->diffForHumans() }} ({{ $advisories['packages'] }} packages).@endif</p>
            @if ($found)
                <ul class="advisories">
                    @foreach ($found as $a)
                        <li><strong>{{ $a['package'] }} {{ $a['version'] }}</strong> — {{ $a['title'] }} @if ($a['cve'])<span class="muted">{{ $a['cve'] }}</span>@endif @if ($a['link'])<a href="{{ $a['link'] }}" target="_blank" rel="noopener noreferrer" class="link">details</a>@endif</li>
                    @endforeach
                </ul>
                <p class="field__hint">Fix: ask your developer to run <code>composer update</code> for these packages and deploy.</p>
            @endif
            <form method="post" action="{{ route('admin.security.advisories') }}">@csrf<button class="btn btn--outline btn--sm" type="submit">Check now</button></form>

            <h4 class="card__subtitle">Website files</h4>
            <p class="muted">{{ $integrity ? 'Last file check: '.($integrity['status'] ?? 'unknown').(isset($integrity['checked_at']) ? ' · '.\Illuminate\Support\Carbon::createFromTimestamp($integrity['checked_at'])->diffForHumans() : '') : 'Not checked yet.' }} <a href="{{ route('admin.system') }}#security" class="link">Details in System &amp; updates</a></p>
        </section>
    </div>

    <section class="card card--flush">
        <div class="card__head card__head--pad"><h3>Team sign-in</h3></div>
        <table class="table">
            <thead><tr><th>User</th><th>Role</th><th>Two-factor</th><th>Last sign-in</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($team as $member)
                    <tr>
                        <td data-label="User">{{ $member->name }} <small class="muted">{{ $member->email }}</small></td>
                        <td data-label="Role">{{ $member->roleLabel() }}</td>
                        <td data-label="Two-factor"><span class="pill {{ $member->hasTwoFactor() ? 'pill--ok' : ($member->mustUseTwoFactor() ? 'pill--off' : '') }}">{{ $member->hasTwoFactor() ? 'On' : ($member->mustUseTwoFactor() ? 'Required – not set up' : 'Off') }}</span></td>
                        <td data-label="Last sign-in">{{ $member->last_login_at?->diffForHumans() ?? '—' }}</td>
                        <td data-label="Status">{{ $member->is_active ? 'Active' : 'Disabled' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="card card--flush">
        <div class="card__head card__head--pad">
            <h3>Audit log</h3>
            <form method="get" class="filter-bar filter-bar--inline">
                <select name="action" aria-label="Action" onchange="this.form.submit()">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>@endforeach
                </select>
            </form>
        </div>
        <table class="table">
            <thead><tr><th>When</th><th>Who</th><th>Action</th><th>What happened</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="{{ in_array($log->action, \App\Support\AuditLog::ALERT, true) ? 'row--alert' : '' }}">
                        <td data-label="When">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                        <td data-label="Who">{{ $log->user?->name ?? 'System / visitor' }}</td>
                        <td data-label="Action"><code>{{ $log->action }}</code></td>
                        <td data-label="What">{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted empty">Nothing logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $logs->links() }}
@endsection
