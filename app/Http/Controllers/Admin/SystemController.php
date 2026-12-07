<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use App\Support\Backup;
use App\Support\DailyJob;
use App\Support\ErrorLog;
use App\Support\Settings;
use App\Support\Updater;
use Illuminate\Support\Carbon;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Log;
use Throwable;

class SystemController extends Controller
{
    public function index(Settings $settings)
    {
        return view('admin.system', [
            'pending' => $pending = Updater::pendingMigrations(),
            'checklist' => $this->launchChecklist($settings, (bool) $pending),
            'backups' => Backup::list(),
            'errorLog' => ErrorLog::recent(8),
            'lastDaily' => DailyJob::lastRun(),
            'integrity' => \App\Support\IntegrityMonitor::lastReport(),
            // Tables may not exist yet when this page is opened to run the update.
            'productCount' => rescue(fn () => Product::count(), 0, report: false),
            'categoryCount' => rescue(fn () => Category::count(), 0, report: false),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    public function migrate()
    {
        try {
            $output = Updater::migrate();
        } catch (Throwable $e) {
            Log::error('Admin migrate failed', ['exception' => $e]);

            return back()->withErrors(['system' => 'Update failed: '.$e->getMessage()]);
        }

        return back()->with('status', 'Database is up to date.')->with('output', $output);
    }

    public function daily()
    {
        return back()->with('status', DailyJob::summary(DailyJob::run()));
    }

    public function securityCheck()
    {
        $report = \App\Support\IntegrityMonitor::check();

        return back()->with('status', $report['status'] === 'alert'
            ? 'Security check: files changed without a deploy — see the list below.'
            : 'Security check finished: no unexpected changes.');
    }

    public function securityAccept()
    {
        \App\Support\IntegrityMonitor::accept();

        return back()->with('status', 'Current files accepted as the reference for the security check.');
    }

    public function backup(Settings $settings)
    {
        try {
            $name = Backup::create((int) $settings->get('backup_keep', 7));
        } catch (Throwable $e) {
            Log::error('Manual backup failed', ['exception' => $e]);

            return back()->withErrors(['system' => 'Backup failed: '.$e->getMessage()]);
        }

        return back()->with('status', "Backup {$name} saved. Download it below and keep a copy off the server.");
    }

    public function downloadBackup(string $name)
    {
        $path = Backup::path($name);
        abort_unless($path, 404);

        return response()->download($path, $name, ['Content-Type' => 'application/gzip']);
    }

    public function downloadUploads()
    {
        try {
            $zip = Backup::zipUploads();
        } catch (Throwable $e) {
            return back()->withErrors(['system' => $e->getMessage()]);
        }

        return response()->download($zip, 'uploads-'.now()->format('Ymd').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /**
     * Things to finish before (and keep true after) moving the site to the real domain.
     *
     * @return array<int, array{label: string, ok: bool, hint: string, optional?: bool}>
     */
    private function launchChecklist(Settings $settings, bool $pending): array
    {
        $appUrl = (string) config('app.url');
        $lastDaily = DailyJob::lastRun();
        $lastBackup = Backup::latestTime();
        $redirects = $pending ? 0 : rescue(fn () => Redirect::count(), 0, report: false);

        return [
            ['label' => 'Database is up to date', 'ok' => ! $pending, 'hint' => 'Click "Run database updates" above.'],
            ['label' => 'Secure address (https)', 'ok' => str_starts_with($appUrl, 'https://'),
                'hint' => "In .env set APP_URL to the https address (now: {$appUrl}), and turn on hPanel → Security → SSL → Force HTTPS."],
            ['label' => 'Debug mode is off', 'ok' => ! config('app.debug'), 'hint' => 'In .env set APP_DEBUG=false. Debug pages can show passwords to visitors.'],
            ['label' => 'Emails are sent', 'ok' => ! in_array(config('mail.default'), ['log', 'array'], true),
                'hint' => 'Set the MAIL_ lines in .env with a Hostinger mailbox (see README → Receiving lead emails). Until then no alerts, reminders or quotations are emailed.'],
            ['label' => 'Daily job runs by itself', 'ok' => $lastDaily && $lastDaily > now()->subHours(26)->getTimestamp(),
                'hint' => 'hPanel → Advanced → Cron Jobs → every hour: php '.base_path('artisan').' unicrop:daily'.($lastDaily ? ' (last run '.Carbon::createFromTimestamp($lastDaily)->diffForHumans().')' : ' (never run yet)')],
            ['label' => 'Recent backup', 'ok' => $lastBackup && $lastBackup > now()->subHours(48)->getTimestamp(),
                'hint' => 'Click "Back up now" below. With the cron job a backup is made every day. Also keep hPanel → Backups switched on.'],
            ['label' => 'Error alerts go to someone', 'ok' => (bool) $settings->get('error_alert_email'), 'hint' => 'Settings → Backups & alerts → error email.'],
            ['label' => 'Contact details filled in', 'ok' => $settings->get('phone_primary') && $settings->get('whatsapp_number') && $settings->get('email_sales') && $settings->get('address'),
                'hint' => 'Settings → Contact: phone, WhatsApp, sales email and address.'],
            ['label' => 'Old website addresses redirected', 'ok' => $redirects > 0, 'optional' => true,
                'hint' => 'Admin → Redirects. Old /product/… addresses already redirect; add other old pages that had Google traffic.'],
            ['label' => 'Google Search Console connected', 'ok' => (bool) $settings->get('google_site_verification'),
                'hint' => 'Settings → SEO → verification code, then submit '.url('/sitemap.xml').' in Search Console.'],
            ['label' => 'Google Analytics 4', 'ok' => (bool) $settings->get('ga4_measurement_id'), 'optional' => true, 'hint' => 'Settings → SEO → GA4 ID. The built-in tracking works without it.'],
            ['label' => 'Search engines allowed', 'ok' => (bool) $settings->get('allow_indexing'),
                'hint' => 'Settings → SEO → "Let Google list this website". Turn on only on the real domain, on launch day, so this test copy stays out of Google.'],
            ['label' => 'Private admin link switched off', 'ok' => blank(config('unicrop.access_token')), 'optional' => true,
                'hint' => 'After setting a password in My profile, remove ADMIN_ACCESS_TOKEN from .env so only the password can open the admin.'],
        ];
    }

    public function importCatalog()
    {
        $seeder = app(CatalogSeeder::class);
        $seeder->run();

        return back()->with('status', "Catalogue import finished: {$seeder->createdCategories} new categories, {$seeder->createdProducts} new tiles. Existing items were left unchanged.");
    }
}
