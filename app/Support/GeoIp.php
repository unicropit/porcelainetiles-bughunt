<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Visitor location from the IP address, for the phone country selector, campaigns and
 * regional recommendations. Sources, in order:
 *  1. Cloudflare headers (CF-IPCountry, and CF-IPCity / CF-Region when "Add visitor location headers" is on)
 *  2. the free MaxMind GeoLite2-City database (Admin → Settings → Location: licence key; the daily job downloads it)
 *  3. the primary country set in admin (India by default)
 */
class GeoIp
{
    public const DB = 'app/geoip/GeoLite2-City.mmdb';

    /** @return array{country: string, state: ?string, city: ?string, source: string} */
    public static function locate(Request $request): array
    {
        if ($request->attributes->has('geoip')) {
            return $request->attributes->get('geoip');
        }

        $fallback = strtoupper((string) rescue(fn () => app(Settings::class)->get('primary_country', 'IN'), 'IN', report: false)) ?: 'IN';
        $result = ['country' => $fallback, 'state' => null, 'city' => null, 'source' => 'default'];

        $cf = strtoupper((string) $request->headers->get('CF-IPCountry'));
        if (preg_match('/^[A-Z]{2}$/', $cf) && ! in_array($cf, ['XX', 'T1'], true)) {
            $result = ['country' => $cf, 'state' => self::header($request, 'CF-Region'), 'city' => self::header($request, 'CF-IPCity'), 'source' => 'cloudflare'];
        }

        if ($result['city'] === null && ($ip = $request->ip()) && ($found = self::lookup($ip))) {
            $result = $found + ['source' => 'maxmind'];
        }

        $request->attributes->set('geoip', $result);

        return $result;
    }

    /** @return array{country: string, state: ?string, city: ?string}|null */
    public static function lookup(string $ip): ?array
    {
        $path = storage_path(self::DB);
        if (! is_file($path) || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        try {
            static $reader = null;
            $reader ??= new Reader($path);
            $row = $reader->get($ip);
            if (! $row || empty($row['country']['iso_code'])) {
                return null;
            }

            return [
                'country' => $row['country']['iso_code'],
                'state' => $row['subdivisions'][0]['names']['en'] ?? null,
                'city' => $row['city']['names']['en'] ?? null,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /** Downloads / refreshes the GeoLite2 database (weekly) when a licence key is set. */
    public static function refresh(bool $force = false): ?string
    {
        $key = trim((string) app(Settings::class)->get('maxmind_license_key'));
        $path = storage_path(self::DB);
        if ($key === '' || (! $force && is_file($path) && filemtime($path) > time() - 7 * 86400)) {
            return null;
        }

        $tmp = storage_path('app/geoip/download-'.uniqid().'.tar.gz');
        try {
            File::ensureDirectoryExists(dirname($path));
            $response = Http::timeout(120)->withOptions(['sink' => $tmp])
                ->get('https://download.maxmind.com/app/geoip_download', ['edition_id' => 'GeoLite2-City', 'license_key' => $key, 'suffix' => 'tar.gz']);
            if (! $response->successful()) {
                return 'Location database download failed (HTTP '.$response->status().'). Check the MaxMind licence key.';
            }
            $phar = new \PharData($tmp);
            foreach (new \RecursiveIteratorIterator($phar) as $file) {
                if (str_ends_with($file->getFilename(), '.mmdb')) {
                    copy($file->getPathname(), $path.'.new');
                    rename($path.'.new', $path);

                    return 'Location database updated.';
                }
            }

            return 'Location database download did not contain a .mmdb file.';
        } catch (Throwable $e) {
            return 'Location database update failed: '.$e->getMessage();
        } finally {
            @unlink($tmp);
        }
    }

    private static function header(Request $request, string $name): ?string
    {
        $value = trim((string) $request->headers->get($name));

        return $value !== '' ? mb_substr(urldecode($value), 0, 100) : null;
    }
}
