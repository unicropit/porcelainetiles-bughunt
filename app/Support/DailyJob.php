<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Housekeeping run by cron ("php artisan unicrop:daily", hourly) or from Admin → System & updates:
 * lead scores, follow-up reminders, privacy clean-up and a daily database backup.
 */
class DailyJob
{
    public static function run(bool $forceBackup = false): array
    {
        $settings = app(Settings::class);
        $result = [
            'scored' => LeadScore::refreshAll(),
            'reminded' => FollowUpReminders::send(),
            'pruned' => Retention::prune((int) $settings->get('retention_months', 13)),
            'anonymized' => Retention::purgeAnonymous((string) $settings->get('anonymous_data', 'anonymize')),
            'backup' => null,
        ];

        // Recommendation numbers (inquiries, views, trend, season, "viewed together") once a day.
        $marker = storage_path('app/recommendations-refreshed');
        if (! is_file($marker) || filemtime($marker) < now()->subHours(20)->getTimestamp()) {
            try {
                $result['recommendations'] = Recommendations::refresh();
                @touch($marker);
            } catch (Throwable $e) {
                Log::error('Recommendation refresh failed: '.$e->getMessage(), ['exception' => $e]);
            }
        }

        // Weekly refresh of the visitor-location database (when a MaxMind key is set).
        if (! app()->runningUnitTests()) {
            $result['geoip'] = rescue(fn () => GeoIp::refresh(), null);
        }

        // Broken-link report, once a week (external links are checked with a HEAD request).
        $linksMarker = storage_path('app/links-checked');
        if (! app()->runningUnitTests() && (! is_file($linksMarker) || filemtime($linksMarker) < now()->subDays(7)->getTimestamp())) {
            $result['broken_links'] = rescue(fn () => SeoChecker::scanLinks(), null);
            @touch($linksMarker);
        }

        // Known vulnerabilities in installed packages (once a day).
        if (! app()->runningUnitTests()) {
            $result['advisories'] = rescue(fn () => Advisories::daily(), null);
        }

        // Tamper alarm: code changed without a deploy, script files in uploads (hourly).
        try {
            $result['integrity'] = app()->runningUnitTests() ? 'skipped' : IntegrityMonitor::check()['status'];
        } catch (Throwable $e) {
            Log::error('Security check failed: '.$e->getMessage(), ['exception' => $e]);
        }

        // One backup a day, even though cron runs hourly.
        $latest = Backup::latestTime();
        if ($forceBackup || ! $latest || $latest < now()->subHours(20)->getTimestamp()) {
            try {
                $result['backup'] = Backup::create((int) $settings->get('backup_keep', 7));
                // Off-site copy (requirements 19.4): email the backup when an address is set.
                $result['backup_emailed'] = self::emailBackup($result['backup']);
            } catch (Throwable $e) {
                Log::error('Daily backup failed: '.$e->getMessage(), ['exception' => $e]);
                $result['backup_error'] = $e->getMessage();
                AuditLog::record('backup.failed', 'The daily database backup failed: '.$e->getMessage());
            }
        }

        File::ensureDirectoryExists(dirname(self::markerPath()));
        File::put(self::markerPath(), (string) now()->getTimestamp());

        return $result;
    }

    /** Sends the day's backup to Settings → Backups & alerts → off-site email (files up to 15 MB). */
    public static function emailBackup(mixed $backup): bool
    {
        $to = (string) app(Settings::class)->get('backup_email');
        $path = is_string($backup) && $backup !== '' ? (str_contains($backup, '/') ? $backup : Backup::dir().'/'.$backup) : null;
        if (! filter_var($to, FILTER_VALIDATE_EMAIL) || ! $path || ! is_file($path) || filesize($path) > 15 * 1024 * 1024) {
            return false;
        }

        try {
            \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\BackupCopy($path));

            return true;
        } catch (Throwable $e) {
            Log::warning('Backup email failed: '.$e->getMessage());

            return false;
        }
    }

    public static function lastRun(): ?int
    {
        return is_file(self::markerPath()) ? (int) File::get(self::markerPath()) : null;
    }

    public static function summary(array $r): string
    {
        $parts = [
            "lead scores refreshed for {$r['scored']} customers",
            "reminders sent to {$r['reminded']} team members",
            'old anonymous history removed: '.number_format($r['pruned']['events']).' events',
        ];
        if ($r['backup']) {
            $parts[] = 'backup saved';
        } elseif (! empty($r['backup_error'])) {
            $parts[] = 'backup FAILED: '.$r['backup_error'];
        }

        return ucfirst(implode('; ', $parts)).'.';
    }

    private static function markerPath(): string
    {
        return dirname(rtrim(Backup::dir(), '/')).'/daily-job-last-run';
    }
}
