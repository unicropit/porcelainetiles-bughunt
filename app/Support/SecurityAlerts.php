<?php

namespace App\Support;

use App\Mail\SecurityNotice;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the admins (and the error-alert address) about security events, at most
 * once every 15 minutes per kind of event so an attack doesn't flood the inbox.
 */
class SecurityAlerts
{
    public const LABELS = [
        'settings.tags' => 'Tracking tags or custom code were changed',
        'user.created' => 'A new admin panel user was added',
        'user.role' => 'An admin panel user\'s role was changed',
        'login.locked' => 'Repeated failed admin sign-ins (account locked for a while)',
        'login.failed_spike' => 'Many failed admin sign-ins',
        'backup.failed' => 'The daily database backup failed',
        'forms.spike' => 'Unusual number of form submissions',
        'files.changed' => 'Website files changed without a deploy',
        'security.advisory' => 'A security advisory affects an installed package',
        'user.2fa_off' => 'Two-factor sign-in was switched off for a user',
    ];

    public static function send(string $action, string $description): void
    {
        if (! Cache::add('security-alert:'.$action, 1, now()->addMinutes(15))) {
            return;
        }

        try {
            $to = User::where('role', User::ROLE_ADMIN)->where('is_active', true)->pluck('email')
                ->push(app(Settings::class)->get('error_alert_email'))
                ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique()->values()->all();

            if (! $to) {
                return;
            }

            $site = app(Settings::class)->get('site_name');
            $title = self::LABELS[$action] ?? $action;
            Mail::to($to)->send(new SecurityNotice("Security alert · {$site}: {$title}", $title."\n\n".$description."\n\nTime: ".now()->toDayDateTimeString()."\n\nSee Admin → Security centre for the full log."));
        } catch (Throwable $e) {
            Log::warning('Security alert email failed: '.$e->getMessage());
        }
    }
}
