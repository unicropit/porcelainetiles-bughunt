<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Advisories;
use App\Support\Backup;
use App\Support\IntegrityMonitor;
use App\Support\Settings;
use Illuminate\Http\Request;
use Throwable;

/** Admin → Security centre (requirements 19): one place for the audit log, team 2FA, advisories and file checks. */
class SecurityController extends Controller
{
    public function index(Request $request, Settings $settings)
    {
        $logs = AuditLog::with('user:id,name,email')
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', str_replace('*', '%', $a).'%'))
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', (int) $u))
            ->latest('id')->paginate(40)->withQueryString();

        $team = User::orderByDesc('is_active')->orderBy('name')->get();

        $checks = [
            ['ok' => (bool) config('app.debug') === false, 'label' => 'Debug mode is off', 'fix' => 'Set APP_DEBUG=false in .env.'],
            ['ok' => str_starts_with((string) config('app.url'), 'https://'), 'label' => 'Site address uses HTTPS', 'fix' => 'Set APP_URL to the https:// address.'],
            ['ok' => config('unicrop.admin_path') !== 'admin', 'label' => 'Admin panel is on a private address', 'fix' => 'Set ADMIN_PATH in .env (e.g. manage-7f3k) and bookmark the new address.'],
            ['ok' => $settings->get('require_2fa', '1') !== '0', 'label' => 'Two-factor sign-in required for admins', 'fix' => 'Settings → Security → Two-factor sign-in.'],
            ['ok' => $team->where('is_active', true)->where('role', User::ROLE_ADMIN)->every(fn (User $u) => $u->hasTwoFactor()), 'label' => 'Every admin has two-factor set up', 'fix' => 'Each admin: My profile → Two-factor sign-in.'],
            ['ok' => (bool) Backup::latestTime() && Backup::latestTime() > now()->subDays(2)->getTimestamp(), 'label' => 'A database backup was made in the last 2 days', 'fix' => 'System & updates → Back up now, and set up the cron job.'],
            ['ok' => filter_var($settings->get('backup_email'), FILTER_VALIDATE_EMAIL) !== false, 'label' => 'Off-site backup copy by email', 'fix' => 'Settings → Backups & alerts → Off-site backup email.'],
            ['ok' => (bool) $settings->get('turnstile_site_key'), 'label' => 'Bot check (Turnstile) on forms', 'fix' => 'Optional: Settings → Security → Cloudflare Turnstile.'],
        ];

        return view('admin.security', [
            'logs' => $logs,
            'team' => $team,
            'checks' => $checks,
            'advisories' => Advisories::lastReport(),
            'integrity' => rescue(fn () => IntegrityMonitor::lastReport(), null, report: false),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function advisories()
    {
        try {
            $report = Advisories::check();
        } catch (Throwable $e) {
            return back()->with('error', 'Could not reach Packagist: '.$e->getMessage());
        }
        $count = count($report['advisories']);

        return back()->with($count ? 'error' : 'status', $count ? "{$count} advisory(ies) affect installed packages — update them (see the list)." : "No known advisories for the {$report['packages']} installed packages.");
    }
}
