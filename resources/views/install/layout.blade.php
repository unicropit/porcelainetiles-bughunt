<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Install · Tiles website</title>
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}">
</head>
<body class="auth">
    <div class="auth__card auth__card--wide">
        <div class="auth__brand">
            <svg viewBox="0 0 40 40" width="44" height="44" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#111111"/><rect x="9" y="9" width="10" height="10" rx="1.5" fill="#ffffff"/><rect x="21" y="9" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="9" y="21" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="21" y="21" width="10" height="10" rx="1.5" fill="#ffffff"/></svg>
            <div><strong>Tiles website</strong><span>Website setup</span></div>
        </div>
        @yield('content')
    </div>
</body>
</html>
