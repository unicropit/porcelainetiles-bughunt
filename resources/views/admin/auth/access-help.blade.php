<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign-in link · {{ $settings->get('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}">
</head>
<body class="auth">
    <div class="auth__card auth__card--wide">
        <div class="auth__brand">
            <svg viewBox="0 0 40 40" width="44" height="44" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#111111"/><rect x="9" y="9" width="10" height="10" rx="1.5" fill="#ffffff"/><rect x="21" y="9" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="9" y="21" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="21" y="21" width="10" height="10" rx="1.5" fill="#ffffff"/></svg>
            <div><strong>{{ $settings->get('site_name') }}</strong><span>Admin sign-in link</span></div>
        </div>
        <h1>This link needs its secret code</h1>
        <p>Your private admin link looks like <code>{{ url('/admin/access') }}/<strong>code</strong></code>. The code is in the website's <code>.env</code> file:</p>
        <ol class="steps-list">
            <li>hPanel → <strong>Files → File Manager</strong> → open <code>public_html</code>.</li>
            <li>Open the file <code>.env</code> (turn on "show hidden files" if you don't see it).</li>
            <li>Find the line <code>ADMIN_ACCESS_TOKEN=…</code>. If it isn't there, add a line <code>ADMIN_ACCESS_TOKEN=</code> followed by any 32+ random letters and numbers, and save.</li>
            <li>Open <code>{{ url('/admin/access') }}/</code> followed by that value, and bookmark it.</li>
        </ol>
        <p class="muted">Or sign in with your email and password at <a href="{{ route('admin.login') }}" class="link">{{ route('admin.login') }}</a>.</p>
    </div>
</body>
</html>
