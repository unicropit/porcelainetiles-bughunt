<?php

namespace App\Support;

use Composer\Semver\Semver;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Known security advisories for the installed packages (requirements 19.3), checked daily against
 * the Packagist security-advisories API using the versions in composer.lock. Admins get one alert
 * per new advisory; the list shows in Admin → Security centre.
 */
class Advisories
{
    public static function reportPath(): string
    {
        return storage_path('app/security/advisories.json');
    }

    /** @return array{checked_at: int, packages: int, advisories: list<array<string, string>>}|null */
    public static function lastReport(): ?array
    {
        $path = self::reportPath();

        return is_file($path) ? json_decode((string) File::get($path), true) : null;
    }

    /** @return array<string, string> package => installed version */
    public static function installed(): array
    {
        $lock = base_path('composer.lock');
        if (! is_file($lock)) {
            return [];
        }
        $data = json_decode((string) File::get($lock), true) ?: [];

        return collect($data['packages'] ?? [])->mapWithKeys(fn ($p) => [$p['name'] => ltrim((string) $p['version'], 'v')])->all();
    }

    public static function check(bool $notify = true): array
    {
        $installed = self::installed();
        $found = [];

        foreach (array_chunk(array_keys($installed), 50) as $chunk) {
            $response = Http::timeout(15)->acceptJson()->get('https://packagist.org/api/security-advisories/', ['packages' => $chunk]);
            if (! $response->successful()) {
                throw new \RuntimeException('Packagist returned '.$response->status());
            }
            foreach ((array) $response->json('advisories', []) as $package => $items) {
                foreach ((array) $items as $a) {
                    $version = $installed[$package] ?? null;
                    if (! $version || ! self::affects($version, (string) ($a['affectedVersions'] ?? ''))) {
                        continue;
                    }
                    $id = (string) ($a['advisoryId'] ?? $a['cve'] ?? md5($package.($a['title'] ?? '')));
                    $found[$id] = [
                        'id' => $id,
                        'package' => $package,
                        'version' => $version,
                        'title' => (string) ($a['title'] ?? 'Security advisory'),
                        'cve' => (string) ($a['cve'] ?? ''),
                        'severity' => (string) ($a['severity'] ?? ''),
                        'link' => (string) ($a['link'] ?? ''),
                        'affected' => (string) ($a['affectedVersions'] ?? ''),
                    ];
                }
            }
        }

        $found = array_values($found);
        $previous = collect(self::lastReport()['advisories'] ?? [])->pluck('id')->all();
        $report = ['checked_at' => now()->getTimestamp(), 'packages' => count($installed), 'advisories' => $found];
        File::ensureDirectoryExists(dirname(self::reportPath()));
        File::put(self::reportPath(), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $new = array_filter($found, fn ($a) => ! in_array($a['id'], $previous, true));
        if ($notify && $new) {
            $list = implode('; ', array_map(fn ($a) => "{$a['package']} {$a['version']}: {$a['title']}", $new));
            AuditLog::record('security.advisory', count($new).' new security advisory(ies) for installed packages: '.$list);
        }

        return $report;
    }

    public static function affects(string $version, string $constraint): bool
    {
        if ($constraint === '') {
            return false;
        }
        try {
            // Packagist uses "|" between ranges and "," inside a range.
            return Semver::satisfies($version, str_replace(',', ' ', $constraint));
        } catch (Throwable) {
            return false;
        }
    }

    /** Daily run from DailyJob (skips when checked in the last 20 hours). */
    public static function daily(): ?int
    {
        $last = self::lastReport()['checked_at'] ?? 0;
        if ($last > now()->subHours(20)->getTimestamp()) {
            return null;
        }

        return count(self::check()['advisories']);
    }
}
