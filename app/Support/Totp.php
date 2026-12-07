<?php

namespace App\Support;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Cache;

/**
 * Time-based one-time passwords (RFC 6238, 30 s, 6 digits) for the admin team's
 * two-factor sign-in. Works with Google Authenticator, Microsoft Authenticator,
 * Authy, 1Password and similar apps.
 */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function code(string $secret, ?int $time = null): string
    {
        $counter = intdiv($time ?? time(), 30);
        $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $counter), self::decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);

        return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** Accepts the current code and one step either side (clock drift); a code works only once. */
    public static function verify(string $secret, string $code, string $replayKey = ''): bool
    {
        $code = preg_replace('/\D+/', '', $code);
        if (strlen($code) !== 6) {
            return false;
        }

        foreach ([-1, 0, 1] as $step) {
            $time = time() + $step * 30;
            if (hash_equals(self::code($secret, $time), $code)) {
                return $replayKey === '' || Cache::add('totp-used:'.$replayKey.':'.intdiv($time, 30), 1, now()->addMinutes(3));
            }
        }

        return false;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account).'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    public static function qrSvg(string $uri): string
    {
        $options = new QROptions(['outputType' => QRCode::OUTPUT_MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => QRCode::ECC_M, 'addQuietzone' => true]);

        return (new QRCode($options))->render($uri);
    }

    /** @return list<string> ten single-use recovery codes */
    public static function recoveryCodes(): array
    {
        return array_map(fn () => strtolower(bin2hex(random_bytes(4)).'-'.bin2hex(random_bytes(4))), range(1, 10));
    }

    private static function decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
