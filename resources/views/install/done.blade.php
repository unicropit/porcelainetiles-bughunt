@extends('install.layout')

@section('content')
    <h1>All set 🎉</h1>
    <p>The database is ready and the admin account <strong>{{ $email }}</strong> has been created.</p>
    @if (empty($link))
        <div class="alert alert--ok">For safety, you can now remove the INSTALL_TOKEN line from .env. The installer is locked either way.</div>
    @endif
    @if (!empty($link))
        <div class="secret-link">
            <p><strong>Your private admin link</strong> — bookmark it now. It signs you in without ID or password, so keep it private.</p>
            <input type="text" value="{{ $link }}" readonly onclick="this.select()" aria-label="Your admin link">
            <a href="{{ $link }}" class="btn btn--primary btn--block">Open the admin now</a>
            <p class="field__hint">It's also saved in the .env file (ADMIN_ACCESS_TOKEN) if you ever lose it.</p>
        </div>
    @elseif ($linkLogin)
        <div class="alert alert--ok">Sign in any time by opening your secret link: <strong>/{{ config('unicrop.admin_path') }}/access/</strong> followed by the ADMIN_ACCESS_TOKEN from .env. Bookmark it.</div>
    @endif
    <div class="form__actions">
        <a href="{{ url('/'.config('unicrop.admin_path')) }}" class="btn btn--primary">Go to admin</a>
        <a href="{{ url('/') }}" class="btn btn--outline">View website</a>
    </div>
@endsection
