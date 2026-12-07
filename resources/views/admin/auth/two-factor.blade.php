<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Two-factor sign-in · {{ $settings->get('site_name') }} Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}">
</head>
<body class="auth">
    <div class="auth__card">
        <div class="auth__brand">
            <svg viewBox="0 0 40 40" width="44" height="44" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#111111"/><rect x="9" y="9" width="10" height="10" rx="1.5" fill="#ffffff"/><rect x="21" y="9" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="9" y="21" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="21" y="21" width="10" height="10" rx="1.5" fill="#ffffff"/></svg>
            <div><strong>{{ $settings->get('site_name') }}</strong><span>Admin panel</span></div>
        </div>

        <h1>Two-factor sign-in</h1>
        <p class="muted" style="margin-bottom:14px">Open your authenticator app and enter the 6-digit code for <strong>{{ $settings->get('site_name') }}</strong>. Lost your phone? Enter one of your recovery codes instead.</p>

        <form method="post" action="{{ route('admin.two-factor.verify') }}" class="form">
            @csrf
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="40" placeholder="123 456">
                @error('code')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn--primary btn--block" type="submit">Verify and sign in</button>
        </form>

        <a href="{{ route('admin.login') }}" class="auth__back">← Start again</a>
    </div>
</body>
</html>
