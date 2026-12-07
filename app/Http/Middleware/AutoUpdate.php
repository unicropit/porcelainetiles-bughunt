<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use App\Support\Updater;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * After a deploy, the first visit applies the new database updates by itself
 * (no "Run database updates" click). Cheap on every other request: it only compares
 * the list of update files with the one already applied.
 */
class AutoUpdate
{
    private const RETRY_AFTER_FAILURE = 600; // seconds

    public function handle(Request $request, Closure $next): Response
    {
        if (config('unicrop.auto_update') && ! $request->is('install', 'install/*') && Installer::isInstalled()
            && (! app()->runningUnitTests() || config('unicrop.auto_update_in_tests'))) {
            self::run();
        }

        return $next($request);
    }

    /** Applies pending updates once per new set of update files. */
    public static function run(): void
    {
        $fingerprint = self::fingerprint();
        $applied = storage_path('app/auto-update-applied');
        if (is_file($applied) && trim((string) file_get_contents($applied)) === $fingerprint) {
            return;
        }

        $failed = storage_path('app/auto-update-failed');
        if (is_file($failed) && filemtime($failed) > time() - self::RETRY_AFTER_FAILURE) {
            return;
        }

        File::ensureDirectoryExists(storage_path('app'));
        $lock = fopen(storage_path('app/auto-update.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return; // another request is updating right now
        }

        try {
            @set_time_limit(300);
            if (Updater::pendingMigrations()) {
                $output = Updater::migrate();
                Log::info('Database updated automatically after a deploy', ['output' => $output]);
            }
            file_put_contents($applied, $fingerprint);
            @unlink($failed);
        } catch (Throwable $e) {
            // The admin still sees "pending updates" on System & updates and can retry by hand.
            Log::error('Automatic database update failed: '.$e->getMessage(), ['exception' => $e]);
            file_put_contents($failed, $e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function fingerprint(): string
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);

        return count($files).':'.basename((string) end($files));
    }
}
