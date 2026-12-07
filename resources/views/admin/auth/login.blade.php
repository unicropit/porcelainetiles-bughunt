<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · {{ $settings->get('site_name') }} Admin</title>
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

        <h1>Sign in</h1>

        @if (session('status'))
            <div class="alert alert--ok" role="status">{{ session('status') }}</div>
        @endif

        <form method="post" action="{{ route('admin.login.attempt') }}" class="form">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn btn--primary btn--block" type="submit">Sign in</button>
        </form>

        @if (\App\Http\Controllers\Admin\GoogleAuthController::enabled())
            <div class="auth__or"><span>or</span></div>
            <a href="{{ route('admin.login.google', ['remember' => 1]) }}" class="btn btn--outline btn--block">
                <svg viewBox="0 0 48 48" width="18" height="18" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                Sign in with Google
            </a>
        @endif

        <a href="{{ route('home') }}" class="auth__back">← Back to website</a>
    </div>
</body>
</html>
