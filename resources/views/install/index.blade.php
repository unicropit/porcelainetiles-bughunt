@extends('install.layout')

@section('content')
    <h1>Set up the website</h1>
    <p class="muted">This one-time step creates the database tables and your admin account. It disappears once it has finished.</p>

    <h2 class="form__section">1. Server check</h2>
    <ul class="checklist checklist--install">
        @foreach ($checks as $check)
            <li class="{{ $check['ok'] ? 'is-done' : 'is-bad' }}">
                <span class="checklist__mark">{{ $check['ok'] ? '✓' : '✗' }}</span>
                <span>{{ $check['label'] }}@unless ($check['ok'])<small>{{ $check['hint'] }}</small>@endunless</span>
            </li>
        @endforeach
    </ul>

    @if ($problems)
        <div class="alert alert--err" role="alert">
            <div><ul>@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul></div>
        </div>
    @endif

    <h2 class="form__section">2. Your admin account</h2>
    <form method="post" action="{{ url('/install') }}" class="form">
        @if ($proofMode === 'token')
            <div class="field">
                <label for="proof">Install token <small>(the INSTALL_TOKEN value from .env)</small></label>
                <input id="proof" name="proof" type="password" required autocomplete="off">
            </div>
        @elseif ($proofMode === 'db_password')
            <div class="field">
                <label for="proof">Database password <small>(the one you created in hPanel → Databases — proves you own this site)</small></label>
                <input id="proof" name="proof" type="password" required autocomplete="off">
            </div>
        @else
            <div class="alert alert--err">Add a line <code>INSTALL_TOKEN=any-long-random-text</code> to .env, reload this page and type the same text here.</div>
            <div class="field">
                <label for="proof">Install token</label>
                <input id="proof" name="proof" type="password" required autocomplete="off">
            </div>
        @endif
        <div class="grid-2">
            <div class="field">
                <label for="name">Your name</label>
                <input id="name" name="name" value="{{ $old['name'] ?? '' }}" required>
            </div>
            <div class="field">
                <label for="email">Your email</label>
                <input id="email" name="email" type="email" value="{{ $old['email'] ?? '' }}" required>
            </div>
        </div>
        <p class="field__hint">No admin password needed — after installing you get a private link that signs you straight in.</p>
        @if ($leftovers)
            <div class="alert alert--err">
                <div>
                    <strong>This database still has the old website's data</strong> ({{ implode(', ', array_slice($leftovers, 0, 6)) }}{{ count($leftovers) > 6 ? '…' : '' }}).
                    The new site needs an empty database.
                    <label class="check" style="margin-top:8px"><input type="checkbox" name="wipe" value="1" required> Delete the old data in this database and start fresh (can't be undone)</label>
                </div>
            </div>
        @endif
        <button class="btn btn--primary btn--block" type="submit" @disabled(! $ready)>Install website</button>
        @unless ($ready)<p class="field__hint">Fix the items marked ✗ and reload this page.</p>@endunless
    </form>
@endsection
