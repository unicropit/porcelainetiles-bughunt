<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails Settings → Backups & alerts → error address when the site hits an error,
 * at most once an hour for the same error. Never throws.
 */
class ErrorAlert
{
    private static bool $sending = false;

    public static function notify(Throwable $e): void
    {
        if (self::$sending || (app()->runningUnitTests() && ! config('unicrop.test_error_alerts'))) {
            return;
        }

        self::$sending = true;
        try {
            $to = rescue(fn () => app(Settings::class)->get('error_alert_email'), null, report: false);
            if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            $key = 'error-alert:'.md5(get_class($e).'|'.$e->getFile().'|'.$e->getLine());
            if (! Cache::add($key, 1, now()->addHour())) {
                return;
            }

            $request = app()->runningInConsole() ? null : request();
            $body = implode("\n", array_filter([
                'The website '.config('app.url').' had an error.',
                '',
                'Error: '.Str::limit($e->getMessage(), 500),
                'Where: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()).':'.$e->getLine(),
                $request ? 'Page: '.$request->method().' '.$request->fullUrl() : 'Page: (background job)',
                'Time: '.now()->toDateTimeString(),
                '',
                'The full details are in storage/logs and on Admin → System & updates.',
                'You get this email at most once an hour for the same error.',
            ], fn ($line) => $line !== null));

            Mail::raw($body, function ($message) use ($to, $e) {
                $message->to($to)->subject('Website error: '.Str::limit(class_basename($e).' — '.$e->getMessage(), 90));
            });
        } catch (Throwable) {
            // Alerts must never break error handling.
        } finally {
            self::$sending = false;
        }
    }
}
