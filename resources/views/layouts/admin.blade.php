@php
    $user = auth()->user();
    $menu = [
        ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard'],
        ['label' => 'Leads', 'icon' => 'inbox', 'route' => 'admin.leads.index', 'match' => ['admin.leads.index', 'admin.leads.show'], 'badge' => rescue(fn () => \App\Models\Lead::where('status', 'new')->count(), 0, report: false)],
        ['label' => 'Pipeline', 'icon' => 'grid', 'route' => 'admin.leads.board', 'match' => 'admin.leads.board'],
        ['label' => 'Follow-ups', 'icon' => 'clock', 'route' => 'admin.followups.index', 'match' => 'admin.followups.*', 'badge' => rescue(fn () => \App\Models\FollowUp::open()->where('user_id', auth()->id())->where('due_at', '<=', now()->endOfDay())->count(), 0, report: false)],
        ['label' => 'Quotations', 'icon' => 'quote', 'route' => 'admin.quotations.index', 'match' => 'admin.quotations.*'],
        ['label' => 'Support tickets', 'icon' => 'mail', 'route' => 'admin.tickets.index', 'match' => 'admin.tickets.*', 'badge' => rescue(fn () => \App\Models\Ticket::where('status', 'open')->count(), 0, report: false)],
        ['label' => 'Customers', 'icon' => 'users', 'route' => 'admin.customers.index', 'match' => 'admin.customers.*'],
        ['label' => 'Visitor journeys', 'icon' => 'trend', 'route' => 'admin.visitors.index', 'match' => 'admin.visitors.*'],
        ['label' => 'Tracked links', 'icon' => 'link', 'route' => 'admin.links.index', 'match' => 'admin.links.*'],
        ['label' => 'Analytics', 'icon' => 'chart', 'route' => 'admin.analytics', 'match' => 'admin.analytics*'],
        ['label' => 'Messages sent', 'icon' => 'mail', 'route' => 'admin.notifications.index', 'match' => 'admin.notifications.*'],
    ];
    $catalogMenu = [
        ['label' => 'Products', 'icon' => 'bag', 'route' => 'admin.products.index', 'match' => 'admin.products.*'],
        ['label' => 'Categories', 'icon' => 'grid', 'route' => 'admin.categories.index', 'match' => 'admin.categories.*'],
        ['label' => 'Blog', 'icon' => 'file', 'route' => 'admin.blog.index', 'match' => 'admin.blog.*'],
        ['label' => 'City pages', 'icon' => 'map-pin', 'route' => 'admin.cities.index', 'match' => 'admin.cities.*'],
        ['label' => 'Campaigns', 'icon' => 'spark', 'route' => 'admin.campaigns.index', 'match' => 'admin.campaigns.*'],
        ['label' => 'Home banners', 'icon' => 'grid', 'route' => 'admin.banners.index', 'match' => 'admin.banners.*'],
        ['label' => 'Seasons', 'icon' => 'clock', 'route' => 'admin.season-boosts.index', 'match' => 'admin.season-boosts.*'],
    ];
    $adminMenu = [
        ['label' => 'Pages', 'icon' => 'file', 'route' => 'admin.pages.index', 'match' => 'admin.pages.*'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings.edit', 'match' => 'admin.settings.*'],
        ['label' => 'Users', 'icon' => 'user', 'route' => 'admin.users.index', 'match' => 'admin.users.*'],
        ['label' => 'SEO checker', 'icon' => 'search', 'route' => 'admin.seo', 'match' => 'admin.seo*'],
        ['label' => 'Redirects', 'icon' => 'arrow-right', 'route' => 'admin.redirects.index', 'match' => 'admin.redirects.*'],
        ['label' => 'Security centre', 'icon' => 'shield', 'route' => 'admin.security', 'match' => 'admin.security*'],
        ['label' => 'System & updates', 'icon' => 'settings', 'route' => 'admin.system', 'match' => 'admin.system*'],
    ];
    $pendingUpdates = $user->isAdmin() ? rescue(fn () => count(\App\Support\Updater::pendingMigrations()), 0, report: false) : 0;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · {{ $settings->get('site_name') }}</title>
    <link rel="icon" href="{{ $settings->assetUrl('favicon') ?? asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}">
</head>
<body>
<div class="shell">
    <aside class="side" id="side">
        <div class="side__brand">
            <svg viewBox="0 0 40 40" width="32" height="32" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#ffffff"/><rect x="9" y="9" width="10" height="10" rx="1.5" fill="#111111"/><rect x="21" y="9" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="9" y="21" width="10" height="10" rx="1.5" fill="#8c8c8c"/><rect x="21" y="21" width="10" height="10" rx="1.5" fill="#111111"/></svg>
            <span>{{ $settings->get('site_name') }}<small>Admin</small></span>
        </div>

        <nav class="side__nav" aria-label="Admin">
            @foreach ($menu as $item)
                @if (isset($item['soon']))
                    <span class="side__link is-soon" title="Arrives in {{ $item['soon'] }}">
                        <x-icon :name="$item['icon']" :size="18" /> {{ $item['label'] }} <em>{{ $item['soon'] }}</em>
                    </span>
                @else
                    <a href="{{ route($item['route']) }}" class="side__link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" /> {{ $item['label'] }}
                        @if (!empty($item['badge']))<span class="side__badge">{{ $item['badge'] }}</span>@endif
                    </a>
                @endif
            @endforeach

            @if ($user->isAdmin())
                <span class="side__label">Catalogue</span>
                @foreach ($catalogMenu as $item)
                    <a href="{{ route($item['route']) }}" class="side__link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" /> {{ $item['label'] }}
                    </a>
                @endforeach

                <span class="side__label">Administration</span>
                @foreach ($adminMenu as $item)
                    <a href="{{ route($item['route']) }}" class="side__link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" /> {{ $item['label'] }}
                    </a>
                @endforeach
            @endif
        </nav>

        <div class="side__foot">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="side__link"><x-icon name="external" :size="18" /> View website</a>
        </div>
    </aside>

    <div class="main">
        <header class="bar">
            <button class="bar__toggle" type="button" aria-label="Toggle menu" aria-controls="side" data-side-toggle><x-icon name="menu" /></button>
            <h1 class="bar__title">@yield('title', 'Admin')</h1>
            <div class="bar__user">
                <a href="{{ route('admin.profile.edit') }}" class="bar__me">
                    <span class="avatar">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                    <span class="bar__me-text">{{ $user->name }}<small>{{ $user->roleLabel() }}</small></span>
                </a>
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn--ghost btn--sm" type="submit" title="Sign out"><x-icon name="logout" :size="16" /><span class="hide-sm">Sign out</span></button>
                </form>
            </div>
        </header>

        @if ($pendingUpdates && ! request()->routeIs('admin.system'))
            <div class="warn-bar" role="alert">
                <strong>Database update needed.</strong> A new version was deployed.
                <a href="{{ route('admin.system') }}">Open System &amp; updates → Run database updates</a>
            </div>
        @endif

        <main class="content">
            @if (session('status'))
                <div class="alert alert--ok" role="status"><x-icon name="check" :size="18" /> {{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert--err" role="alert"><x-icon name="x" :size="18" /> {{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert--err" role="alert">
                    <x-icon name="x" :size="18" />
                    <div>
                        <strong>Please fix the following:</strong>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script>
    document.querySelector('[data-side-toggle]')?.addEventListener('click', function () {
        document.body.classList.toggle('side-open');
    });
    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) { if (!confirm(form.dataset.confirm)) e.preventDefault(); });
    });
    // SEO panel: live Google preview and character counts.
    document.querySelectorAll('[data-seo-panel]').forEach(function (panel) {
        var brand = panel.dataset.brand || '';
        var title = panel.querySelector('[data-serp-source="title"]'), desc = panel.querySelector('[data-serp-source="desc"]');
        var update = function () {
            var t = (title.value || title.placeholder) + brand;
            panel.querySelector('[data-serp-title]').textContent = t;
            panel.querySelector('[data-serp-desc]').textContent = desc.value;
            var tc = panel.querySelector('[data-count-for="meta_title"]'), dc = panel.querySelector('[data-count-for="meta_description"]');
            tc.textContent = '(' + t.length + ' characters incl. brand; about 50–60)'; tc.classList.toggle('is-over', t.length > 65);
            dc.textContent = '(' + desc.value.length + ' characters; aim for 140–155)'; dc.classList.toggle('is-over', desc.value.length > 160);
        };
        [title, desc].forEach(function (el) { el.addEventListener('input', update); });
    });
</script>
</body>
</html>
