@extends('install.layout')

@section('content')
    <h1>Set up the website</h1>
    <p class="muted">One form, one click. This page connects the database, creates your admin and gives you a private sign-in link. It locks itself afterwards.</p>

    <ul class="checklist checklist--install">
        @foreach ($checks as $check)
            @unless ($check['ok'])
                <li class="is-bad"><span class="checklist__mark">✗</span><span>{{ $check['label'] }}<small>{{ $check['hint'] }}</small></span></li>
            @endunless
        @endforeach
        @if ($ready)
            <li class="is-done"><span class="checklist__mark">✓</span><span>Server is ready</span></li>
        @endif
    </ul>

    @if ($problems)
        <div class="alert alert--err" role="alert"><div><ul>@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul></div></div>
    @endif

    <form method="post" action="{{ url('/install') }}" class="form">
        <h2 class="form__section">1. Database <small class="muted">— from hPanel → Databases → MySQL Databases</small></h2>
        <p class="field__hint">No database yet? In hPanel → Databases → MySQL Databases, create one: type a name, a user and a password, click <strong>Create</strong>, then copy them here.</p>
        <div class="grid-2">
            <div class="field">
                <label for="db_database">Database name</label>
                <input id="db_database" name="db_database" value="{{ $old['db_database'] ?? '' }}" required placeholder="{{ $account ? $account.'_tiles' : 'tiles' }}" autocomplete="off">
            </div>
            <div class="field">
                <label for="db_username">Database user</label>
                <input id="db_username" name="db_username" value="{{ $old['db_username'] ?? '' }}" required placeholder="{{ $account ? $account.'_admin' : 'admin' }}" autocomplete="off">
            </div>
        </div>
        <div class="field">
            <label for="db_password">Database password</label>
            <input id="db_password" name="db_password" type="password" autocomplete="off">
        </div>

        <h2 class="form__section">2. You</h2>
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
        <p class="field__hint">No password needed — you'll get a private link that signs you straight into the admin.</p>
        <label class="check"><input type="checkbox" name="wipe" value="1" @checked(!empty($old['wipe']))> If this database has an old website's tables, delete them and start fresh</label>

        <button class="btn btn--primary btn--block" type="submit" @disabled(! $ready)>Install website</button>
    </form>
@endsection
