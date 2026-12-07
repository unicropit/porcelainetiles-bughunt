<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Makes every favicon size from one square upload: 16, 32 and 48 (browser
 * tabs), 180 (Apple touch icon), 192 and 512 (Android / web app) plus a
 * multi-size favicon.ico.
 *
 * Contrast rule: a bright icon gets a dark background, a dark icon keeps a
 * transparent background (Apple icons can't be transparent, so they get white).
 */
class FaviconGenerator
{
    public const DIR = 'uploads/branding/icons';

    public const SIZES = [16, 32, 48, 180, 192, 512];

    public const DARK = [17, 17, 17];

    public const LIGHT = [255, 255, 255];

    /**
     * @param  string  $background  auto | dark | light | transparent
     * @return array{background: string, brightness: float}|null
     */
    public static function generate(string $source, string $background = 'auto'): ?array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return null;
        }

        try {
            $image = @imagecreatefromstring((string) file_get_contents($source));
            if (! $image) {
                return null;
            }
            imagepalettetotruecolor($image);
            imagesavealpha($image, true);

            $brightness = self::brightness($image);
            if ($background === 'auto') {
                $background = $brightness > 0.6 ? 'dark' : 'transparent';
            }

            File::ensureDirectoryExists(public_path(self::DIR));
            $pngs = [];
            foreach (self::SIZES as $size) {
                $bg = $background === 'transparent' && $size === 180 ? 'light' : $background;
                $icon = self::resize($image, $size, $bg);
                ob_start();
                imagepng($icon, null, 9);
                $pngs[$size] = (string) ob_get_clean();
                imagedestroy($icon);
                file_put_contents(public_path(self::DIR."/icon-{$size}.png"), $pngs[$size]);
            }
            imagedestroy($image);

            file_put_contents(public_path(self::DIR.'/favicon.ico'), self::ico([16 => $pngs[16], 32 => $pngs[32], 48 => $pngs[48]]));

            return ['background' => $background, 'brightness' => round($brightness, 2)];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public static function exists(): bool
    {
        return is_file(public_path(self::DIR.'/icon-32.png'));
    }

    public static function clear(): void
    {
        File::deleteDirectory(public_path(self::DIR));
    }

    /** Average brightness (0–1) of the visible pixels. */
    public static function brightness(\GdImage $image): float
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $step = max(1, (int) floor(min($w, $h) / 64));
        $sum = 0.0;
        $n = 0;
        for ($x = 0; $x < $w; $x += $step) {
            for ($y = 0; $y < $h; $y += $step) {
                $rgba = imagecolorat($image, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F; // 0 opaque … 127 transparent
                if ($alpha > 63) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $sum += (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;
                $n++;
            }
        }

        return $n ? $sum / $n : 0.5;
    }

    private static function resize(\GdImage $image, int $size, string $background): \GdImage
    {
        $icon = imagecreatetruecolor($size, $size);
        imagealphablending($icon, false);
        imagesavealpha($icon, true);
        $fill = match ($background) {
            'dark' => imagecolorallocatealpha($icon, ...[...self::DARK, 0]),
            'light' => imagecolorallocatealpha($icon, ...[...self::LIGHT, 0]),
            default => imagecolorallocatealpha($icon, 0, 0, 0, 127),
        };
        imagefilledrectangle($icon, 0, 0, $size, $size, $fill);
        imagealphablending($icon, true);

        // Coloured backgrounds get a little padding so rounded masks don't cut the icon.
        $pad = $background === 'transparent' ? 0 : (int) round($size * 0.1);
        imagecopyresampled($icon, $image, $pad, $pad, 0, 0, $size - 2 * $pad, $size - 2 * $pad, imagesx($image), imagesy($image));

        return $icon;
    }

    /** ICO container with PNG images (supported by every current browser). */
    private static function ico(array $pngs): string
    {
        $header = pack('vvv', 0, 1, count($pngs));
        $offset = 6 + 16 * count($pngs);
        $dir = '';
        $data = '';
        foreach ($pngs as $size => $png) {
            $dir .= pack('CCCCvvVV', $size >= 256 ? 0 : $size, $size >= 256 ? 0 : $size, 0, 0, 1, 32, strlen($png), $offset + strlen($data));
            $data .= $png;
        }

        return $header.$dir.$data;
    }
}
