<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SplFileInfo;
use Throwable;

/**
 * Tamper alarm for the files on the server.
 *  - Remembers a fingerprint of every code file (PHP, .htaccess, JS) right after each deploy
 *    (a deploy is recognised by the git commit changing).
 *  - Hourly with the daily job: any code file changed, added or removed WITHOUT a deploy is reported
 *    (that is how injected malware usually shows up), together with dangerous-looking code.
 *  - Script files dropped into uploads/ or assets/ (web shells) are moved out of the web root at once.
 * Findings are emailed (Settings → Backups & alerts) and shown on Admin → System & updates.
 */
class IntegrityMonitor
{
    private const WATCH_EXT = ['php', 'phtml', 'phar', 'inc', 'htaccess', 'js', 'env'];

    private const SKIP_DIRS = ['storage', 'node_modules', '.git', 'uploads', 'tests'];

    private const EXECUTABLE = '/\.(php\d*|phtml|phar|pht|pl|py|cgi|sh|asp|aspx|jsp|shtml|htaccess)$/i';

    private const SUSPICIOUS = '/eval\s*\(\s*(base64_decode|gzinflate|gzuncompress|str_rot13|\$_(POST|GET|REQUEST|COOKIE|SERVER))|assert\s*\(\s*\$_|preg_replace\s*\(\s*[\'"].*\/e[\'"]|\$\{?\s*[\'"]?_(POST|GET|REQUEST|COOKIE)[\'"]?\s*\}?\s*\[[^\]]*\]\s*\(|(shell_exec|passthru|proc_open|popen|pcntl_exec)\s*\(\s*\$_|FilesMan|WSOsetcookie|c99sh|r57shell|b374k|<\?php\s+@?eval/i';

    public static function baselinePath(): string
    {
        return storage_path('app/integrity-baseline.json');
    }

    public static function reportPath(): string
    {
        return storage_path('app/integrity-report.json');
    }

    /** @return array{status: string, changed: array, added: array, removed: array, suspicious: array, quarantined: array, checked_at: string} */
    public static function check(bool $notify = true): array
    {
        $quarantined = self::quarantineUploads();
        $commit = self::commit();
        $files = self::fingerprints();
        $baseline = is_file(self::baselinePath()) ? json_decode((string) file_get_contents(self::baselinePath()), true) : null;

        if (! $baseline || ($commit && ($baseline['commit'] ?? null) !== $commit)) {
            // First run, or a new deploy: these files are the new normal.
            self::saveBaseline($files, $commit);
            $report = ['status' => $baseline ? 'baseline-updated' : 'baseline-created', 'changed' => [], 'added' => [], 'removed' => [],
                'suspicious' => self::suspicious(array_keys($files)), 'quarantined' => $quarantined, 'checked_at' => now()->toDateTimeString(), 'commit' => $commit];
        } else {
            $old = $baseline['files'] ?? [];
            $changed = array_keys(array_filter($files, fn ($h, $f) => isset($old[$f]) && $old[$f] !== $h, ARRAY_FILTER_USE_BOTH));
            $added = array_keys(array_diff_key($files, $old));
            $removed = array_keys(array_diff_key($old, $files));
            $report = [
                'status' => ($changed || $added || $removed || $quarantined) ? 'alert' : 'ok',
                'changed' => array_slice($changed, 0, 200), 'added' => array_slice($added, 0, 200), 'removed' => array_slice($removed, 0, 200),
                'suspicious' => self::suspicious(array_merge($changed, $added)),
                'quarantined' => $quarantined, 'checked_at' => now()->toDateTimeString(), 'commit' => $commit,
            ];
        }
        if ($report['suspicious'] && $report['status'] !== 'alert') {
            $report['status'] = 'alert';
        }

        File::ensureDirectoryExists(dirname(self::reportPath()));
        file_put_contents(self::reportPath(), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        if ($notify && $report['status'] === 'alert') {
            self::notify($report);
        }

        return $report;
    }

    /** "These changes were mine": the current files become the reference. */
    public static function accept(): void
    {
        self::saveBaseline(self::fingerprints(), self::commit());
        @unlink(self::reportPath());
    }

    public static function lastReport(): ?array
    {
        return is_file(self::reportPath()) ? json_decode((string) file_get_contents(self::reportPath()), true) : null;
    }

    /** @return array<string, string> relative path => hash */
    private static function fingerprints(): array
    {
        $base = base_path();
        $out = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            function (SplFileInfo $file) use ($base) {
                $rel = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($base))), '/');
                if ($file->isDir()) {
                    return ! in_array(explode('/', $rel)[0], self::SKIP_DIRS, true) && $rel !== 'bootstrap/cache';
                }
                $ext = strtolower($file->getExtension() ?: ltrim($file->getFilename(), '.'));

                return in_array($ext, self::WATCH_EXT, true) && $file->getFilename() !== '.env';
            }
        ));
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! $file->isReadable()) {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($base))), '/');
            $out[$rel] = hash_file('sha1', $file->getPathname());
        }
        ksort($out);

        return $out;
    }

    private static function saveBaseline(array $files, ?string $commit): void
    {
        File::ensureDirectoryExists(dirname(self::baselinePath()));
        file_put_contents(self::baselinePath(), json_encode(['commit' => $commit, 'created_at' => now()->toDateTimeString(), 'files' => $files]));
    }

    /** Commit currently checked out (Hostinger's Git deploy keeps .git next to the site; blocked from the web). */
    public static function commit(): ?string
    {
        $git = base_path('.git');
        $head = @file_get_contents($git.'/HEAD');
        if (! $head) {
            return null;
        }
        $head = trim($head);
        if (! str_starts_with($head, 'ref:')) {
            return $head;
        }
        $ref = trim(substr($head, 4));
        if (is_file($git.'/'.$ref)) {
            return trim((string) file_get_contents($git.'/'.$ref));
        }
        foreach (explode("\n", (string) @file_get_contents($git.'/packed-refs')) as $line) {
            if (str_ends_with(trim($line), ' '.$ref)) {
                return strtok($line, ' ');
            }
        }

        return null;
    }

    /** Dangerous-looking code in the given files (paths relative to the site). */
    private static function suspicious(array $paths): array
    {
        $hits = [];
        foreach ($paths as $rel) {
            if ($rel === 'app/Support/IntegrityMonitor.php') {
                continue; // holds the patterns themselves
            }
            if (str_starts_with($rel, 'vendor/') && count($paths) > 500) {
                continue; // first baseline: vendor is scanned only when it changes
            }
            $content = @file_get_contents(base_path($rel), false, null, 0, 2_000_000);
            if ($content !== false && preg_match(self::SUSPICIOUS, $content, $m)) {
                $hits[] = $rel.' — '.Str::limit(trim($m[0]), 60);
            }
        }

        return array_slice($hits, 0, 50);
    }

    /** Script files have no business in uploads/ or assets/: move them to storage/app/quarantine. */
    private static function quarantineUploads(): array
    {
        $moved = [];
        foreach (['uploads', 'assets'] as $dir) {
            $root = base_path($dir);
            if (! is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root, true) as $file) {
                $rel = $dir.'/'.str_replace('\\', '/', $file->getRelativePathname());
                if ($rel === 'uploads/.htaccess' || ! preg_match(self::EXECUTABLE, $file->getFilename()) && ! self::looksLikeCode($file->getPathname())) {
                    continue;
                }
                $target = storage_path('app/quarantine/'.now()->format('Ymd-His').'-'.str_replace('/', '__', $rel));
                File::ensureDirectoryExists(dirname($target));
                if (@rename($file->getPathname(), $target)) {
                    $moved[] = $rel;
                    Log::warning('Quarantined a script file found in '.$dir, ['file' => $rel]);
                }
            }
        }

        return $moved;
    }

    /** An "image" or other upload that actually contains PHP code. */
    private static function looksLikeCode(string $path): bool
    {
        if (! str_starts_with(str_replace('\\', '/', $path), str_replace('\\', '/', base_path('uploads')))) {
            return false;
        }
        $head = (string) @file_get_contents($path, false, null, 0, 65536);

        // Only unmistakable PHP openers: short tags like "<?=" also occur by chance inside image data.
        return (bool) preg_match('/<\?php[\s;]|<script\b[^>]*language\s*=\s*["\']?php/i', $head);
    }

    private static function notify(array $report): void
    {
        $to = rescue(fn () => app(Settings::class)->get('error_alert_email') ?: app(Settings::class)->get('email_sales'), null, report: false);
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $signature = md5(json_encode([$report['changed'], $report['added'], $report['removed'], $report['quarantined'], $report['suspicious']]));
        $sent = storage_path('app/integrity-notified');
        if (is_file($sent) && trim((string) file_get_contents($sent)) === $signature) {
            return; // already told about exactly these changes
        }

        $lines = ['Files on '.config('app.url').' changed without a deploy. This can mean an attack (injected code).', ''];
        foreach (['changed' => 'Changed', 'added' => 'New', 'removed' => 'Removed', 'quarantined' => 'Script files removed from uploads/assets', 'suspicious' => 'Dangerous-looking code'] as $key => $label) {
            if ($report[$key]) {
                $lines[] = $label.':';
                foreach (array_slice($report[$key], 0, 30) as $item) {
                    $lines[] = '  - '.$item;
                }
                $lines[] = '';
            }
        }
        $lines[] = 'If you made these changes yourself, open Admin → System & updates → Security check → "These changes were mine".';
        $lines[] = 'Otherwise: deploy again from hPanel → Git (restores the original files), change your passwords, and run hPanel → Security → Malware Scanner.';

        try {
            Mail::to($to)->send(new \App\Mail\SecurityNotice('Security alert: website files changed', implode("\n", $lines)));
            file_put_contents($sent, $signature);
        } catch (Throwable $e) {
            Log::warning('Integrity alert email failed: '.$e->getMessage());
        }
    }
}
