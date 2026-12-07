@extends('layouts.admin')

@section('title', 'System & updates')

@section('content')
    <div class="grid-2">
        <section class="card">
            <div class="card__head">
                <h3>Database updates</h3>
                <span class="pill {{ $pending ? '' : 'pill--ok' }}">{{ $pending ? count($pending).' pending' : 'Up to date' }}</span>
            </div>
            @if ($pending)
                <p class="muted">A new version was deployed that needs database changes. Run them once:</p>
                <ul class="mono-list">@foreach ($pending as $name)<li>{{ $name }}</li>@endforeach</ul>
                <form method="post" action="{{ route('admin.system.migrate') }}">
                    @csrf
                    <button class="btn btn--primary" type="submit">Run database updates</button>
                </form>
            @else
                <p class="muted">Nothing to do. After each deploy, check this page.</p>
            @endif
            @if (session('output'))
                <pre class="output">{{ session('output') }}</pre>
            @endif
        </section>

        <section class="card">
            <div class="card__head"><h3>Catalogue import</h3></div>
            <p class="muted">Adds the starting tile collections and designs (sizes, specifications, FAQs and SEO text) that are missing. Products that already exist are not changed, so it's safe to run again.</p>
            <p class="stat-line"><strong>{{ $categoryCount }}</strong> categories · <strong>{{ $productCount }}</strong> products in the catalogue</p>
            <form method="post" action="{{ route('admin.system.import') }}" data-confirm="Import the catalogue now?">
                @csrf
                <button class="btn btn--outline" type="submit" @disabled($pending)>Import catalogue</button>
                @if ($pending)<p class="field__hint">Run the database updates first.</p>@endif
            </form>
        </section>
    </div>

    @php
        $required = collect($checklist)->reject(fn ($c) => $c['optional'] ?? false);
        $done = $required->where('ok', true)->count();
    @endphp
    <section class="card" style="margin-top:20px" id="launch">
        <div class="card__head">
            <h3>Go-live checklist</h3>
            <span class="pill {{ $done === $required->count() ? 'pill--ok' : '' }}">{{ $done }} of {{ $required->count() }} done</span>
        </div>
        <p class="muted">Work through this before moving the website to the real domain. Items marked "optional" are nice to have.</p>
        <ul class="checklist-go">
            @foreach ($checklist as $item)
                <li class="{{ $item['ok'] ? 'is-ok' : '' }} {{ ($item['optional'] ?? false) ? 'is-optional' : '' }}">
                    <span class="checklist-go__mark" aria-hidden="true"><x-icon :name="$item['ok'] ? 'check' : 'x'" :size="13" /></span>
                    <div>
                        <strong>{{ $item['label'] }} @if ($item['optional'] ?? false)<span class="muted">(optional)</span>@endif</strong>
                        <span class="sr-only">{{ $item['ok'] ? 'Done' : 'To do' }}</span>
                        @unless ($item['ok'])<small>{{ $item['hint'] }}</small>@endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="grid-2" style="margin-top:20px">
        <section class="card">
            <div class="card__head"><h3>Backups</h3><span class="pill">{{ count($backups) }} kept</span></div>
            <p class="muted">A copy of the whole database (leads, customers, journeys, products, settings). It's made every day by the daily job. Download one now and then and keep it off the server. Restore: hPanel → phpMyAdmin → Import.</p>
            @if ($backups)
                <ul class="backup-list">
                    @foreach ($backups as $b)
                        <li>
                            <span>{{ \Illuminate\Support\Carbon::createFromTimestamp($b['time'])->timezone(config('app.timezone'))->format('j M Y, H:i') }} <span class="muted">· {{ number_format($b['size'] / 1024, 0) }} KB</span></span>
                            <a class="link" href="{{ route('admin.system.backup.download', $b['name']) }}">Download</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="muted"><strong>No backups yet.</strong></p>
            @endif
            <div class="btn-row">
                <form method="post" action="{{ route('admin.system.backup') }}">@csrf<button class="btn btn--primary" type="submit" @disabled($pending)>Back up now</button></form>
                <a class="btn btn--outline" href="{{ route('admin.system.uploads') }}">Download photos &amp; PDFs (.zip)</a>
            </div>
        </section>

        <section class="card">
            <div class="card__head"><h3>Daily job</h3>
                <span class="pill {{ $lastDaily && $lastDaily > now()->subHours(26)->getTimestamp() ? 'pill--ok' : '' }}">{{ $lastDaily ? 'Ran '.\Illuminate\Support\Carbon::createFromTimestamp($lastDaily)->diffForHumans() : 'Never ran' }}</span>
            </div>
            <p class="muted">Refreshes lead scores, emails follow-up reminders, removes anonymous visitor history older than {{ $settings->get('retention_months', 13) }} months and makes the daily backup.
                Set it up once: hPanel → Advanced → <strong>Cron Jobs</strong> → every hour: <code class="break">php {{ base_path('artisan') }} unicrop:daily</code></p>
            <form method="post" action="{{ route('admin.system.daily') }}" style="margin-top:10px">@csrf<button class="btn btn--outline" type="submit" @disabled($pending)>Run now</button></form>
        </section>
    </div>

    <section class="card" style="margin-top:20px" id="security">
        <div class="card__head">
            <h3>Security check (tamper alarm)</h3>
            @php($ist = $integrity['status'] ?? null)
            <span class="pill {{ $ist === 'alert' ? '' : ($ist ? 'pill--ok' : '') }}">{{ ['alert' => 'Changes found', 'ok' => 'No unexpected changes', 'baseline-created' => 'Watching', 'baseline-updated' => 'Watching (new deploy)'][$ist] ?? 'Not run yet' }}</span>
        </div>
        <p class="muted">Every hour (with the daily job) the site compares its code files with the ones from the last deploy. Changes nobody deployed — the usual sign of injected malware — are emailed to the error-alert address. Script files found in uploads/ or assets/ are moved out of the website at once.
            @if ($integrity)Last check: {{ $integrity['checked_at'] }}.@endif</p>
        @if ($ist === 'alert')
            <div class="alert alert--warn">
                @foreach (['changed' => 'Changed files', 'added' => 'New files', 'removed' => 'Removed files', 'quarantined' => 'Script files removed from uploads/assets', 'suspicious' => 'Dangerous-looking code'] as $key => $label)
                    @if (! empty($integrity[$key]))
                        <strong>{{ $label }} ({{ count($integrity[$key]) }})</strong>
                        <ul class="mono-list">@foreach (array_slice($integrity[$key], 0, 20) as $f)<li class="break">{{ $f }}</li>@endforeach</ul>
                    @endif
                @endforeach
                <p>If you didn't make these changes: deploy again from hPanel → Git (it restores the original files), change your passwords and run hPanel → Security → Malware Scanner.</p>
            </div>
        @endif
        <div class="btn-row">
            <form method="post" action="{{ route('admin.system.security.check') }}">@csrf<button class="btn btn--outline" type="submit">Check now</button></form>
            @if ($ist === 'alert')
                <form method="post" action="{{ route('admin.system.security.accept') }}" data-confirm="Only if you made these changes yourself. Accept them as the new reference?">@csrf<button class="btn btn--danger" type="submit">These changes were mine</button></form>
            @endif
        </div>
    </section>

    <section class="card" style="margin-top:20px">
        <div class="card__head"><h3>Recent errors</h3><span class="pill {{ $errorLog ? '' : 'pill--ok' }}">{{ $errorLog ? count($errorLog).' different' : 'None' }}</span></div>
        @if ($errorLog)
            <p class="muted">From the website's error log. Send these to your developer if something isn't working. {{ $settings->get('error_alert_email') ? 'New errors are emailed to '.$settings->get('error_alert_email').'.' : 'Set an email in Settings → Backups & alerts to be told about new errors.' }}</p>
            <ul class="error-list">
                @foreach ($errorLog as $e)
                    <li><span class="muted">{{ $e['time'] }} · {{ $e['level'] }} @if ($e['count'] > 1)· {{ $e['count'] }}×@endif</span><code>{{ $e['message'] }}</code></li>
                @endforeach
            </ul>
        @else
            <p class="muted">No errors logged recently.</p>
        @endif
        <p class="muted" style="margin-top:12px">Uptime monitor (free, e.g. UptimeRobot): watch <code class="break">{{ url('/up') }}</code>. It checks the website and the database.</p>
    </section>

    <section class="card" style="margin-top:20px">
        <div class="card__head"><h3>Server</h3></div>
        <p class="muted">PHP {{ $php }} · Laravel {{ $laravel }} · Environment: {{ app()->environment() }} · Photos converted to WebP: {{ function_exists('imagewebp') ? 'yes' : 'no (GD WebP missing)' }}</p>
    </section>
@endsection
