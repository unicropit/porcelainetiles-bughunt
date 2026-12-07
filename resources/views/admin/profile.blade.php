@extends('layouts.admin')

@section('title', 'My profile')

@section('content')
    <form method="post" action="{{ route('admin.profile.update') }}" class="card form form--narrow">
        @csrf
        @method('put')

        <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
        </div>

        <h3 class="form__section">{{ $viaLink ? 'Set your password' : 'Change password' }}</h3>
        @if ($viaLink)
            <p class="field__hint">You signed in with your private admin link, so you don't need the old password. After saving, you can also sign in at /{{ config('unicrop.admin_path') }}/login with <strong>{{ $user->email }}</strong> and this password.</p>
        @else
            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password">
            </div>
        @endif
        <div class="grid-2">
            <div class="field">
                <label for="password">New password</label>
                <input id="password" type="password" name="password" autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
            </div>
        </div>
        <p class="field__hint">Leave the password fields empty to keep your current password.</p>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">Save profile</button>
        </div>
    </form>

    <section class="card form form--narrow" id="two-factor" style="margin-top:20px">
        <h3 class="form__section" style="border:0;padding:0;margin:0">Two-factor sign-in</h3>
        @if ($user->hasTwoFactor())
            <p><span class="pill pill--ok">On</span> Since {{ $user->two_factor_confirmed_at->format('j M Y') }}. You'll be asked for a code from your authenticator app when you sign in. {{ count((array) $user->two_factor_recovery_codes) }} recovery codes left.</p>
            @if (session('recovery_codes'))
                <div class="alert alert--ok">
                    <div><strong>Save these recovery codes somewhere safe.</strong> Each one signs you in once if you lose your phone. They won't be shown again.
                        <pre class="output">{{ implode("\n", session('recovery_codes')) }}</pre></div>
                </div>
            @endif
            <form method="post" action="{{ route('admin.profile.two-factor.disable') }}" class="form" data-confirm="Switch off two-factor sign-in?">
                @csrf
                @method('delete')
                <div class="field">
                    <label for="disable_code">Code from your app (to switch it off)</label>
                    <input id="disable_code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="40" required>
                    @error('disable_code')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn--outline" type="submit" @disabled($user->mustUseTwoFactor())>Switch off</button>
                @if ($user->mustUseTwoFactor())<p class="field__hint">Two-factor sign-in is required for your role (Settings → Security).</p>@endif
            </form>
        @elseif ($setup)
            @if ($setup['qr'])
                <p>1. Install an authenticator app (Google Authenticator, Microsoft Authenticator, Authy…). 2. Scan this code. 3. Enter the 6-digit code it shows.</p>
                <div class="qr">{!! $setup['qr'] !!}</div>
                <p class="field__hint">Can't scan? Enter this key in the app: <code class="mono">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</code></p>
            @else
                <p>1. Install an authenticator app (Google Authenticator, Microsoft Authenticator, Authy…). 2. In the app, choose "Enter a setup key" and type this key: <code class="mono">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</code> 3. Enter the 6-digit code it shows.</p>
            @endif
            <form method="post" action="{{ route('admin.profile.two-factor.confirm') }}" class="form">
                @csrf
                <div class="field">
                    <label for="tf_code">6-digit code</label>
                    <input id="tf_code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
                    @error('tf_code')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn--primary" type="submit">Turn on two-factor sign-in</button>
            </form>
        @else
            @if ($user->mustUseTwoFactor())
                <div class="alert alert--err" role="alert"><div><strong>Two-factor sign-in is required for your account.</strong> Set it up now to keep using the admin panel.</div></div>
            @endif
            <p class="muted">Protects the admin panel even if your password leaks: after the password you also enter a code from an app on your phone.</p>
            <form method="post" action="{{ route('admin.profile.two-factor.start') }}">
                @csrf
                <button class="btn btn--primary" type="submit">Set up two-factor sign-in</button>
            </form>
        @endif
    </section>
@endsection
