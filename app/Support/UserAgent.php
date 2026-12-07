<?php

namespace App\Support;

/**
 * Tiny user-agent reader: enough for "Mobile · Chrome · Android" in the CRM.
 */
class UserAgent
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|whatsapp\/|telegrambot|curl|wget|python-requests|httpclient|monitor|lighthouse|pingdom|uptime/i';

    public static function isBot(?string $ua): bool
    {
        return $ua === null || $ua === '' || (bool) preg_match(self::BOTS, $ua);
    }

    /**
     * @return array{device: string, browser: string, os: string}
     */
    public static function parse(?string $ua): array
    {
        $ua = (string) $ua;

        $device = match (true) {
            (bool) preg_match('/iPad|Tablet|(Android(?!.*Mobile))/i', $ua) => 'tablet',
            (bool) preg_match('/Mobi|iPhone|Android/i', $ua) => 'mobile',
            default => 'desktop',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };

        $os = match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/', $ua) => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other',
        };

        return compact('device', 'browser', 'os');
    }
}
