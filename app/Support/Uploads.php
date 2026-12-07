<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores admin uploads under uploads/ in the web root (PHP execution is
 * disabled there by uploads/.htaccess). JPEG and PNG photos are resized to
 * at most MAX_WIDTH pixels and saved as WebP, which is much lighter on mobile.
 */
class Uploads
{
    public const MAX_WIDTH = 1600;

    public const WEBP_QUALITY = 82;

    public static function store(UploadedFile $file, string $dir, string $prefix = '', bool $optimize = true): string
    {
        $dir = 'uploads/'.trim($dir, '/');
        File::ensureDirectoryExists(public_path($dir));

        $base = trim(Str::slug($prefix).'-'.Str::random(8), '-');
        $extension = strtolower($file->extension());

        if ($optimize && in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            $webp = $dir.'/'.$base.'.webp';
            if (self::toWebp($file->getRealPath(), public_path($webp))) {
                return $webp;
            }
        }

        $name = $base.'.'.$extension;
        $file->move(public_path($dir), $name);

        return $dir.'/'.$name;
    }

    /** Resize and convert with GD; false (and nothing written) when GD can't handle the file. */
    public static function toWebp(string $source, string $target): bool
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        try {
            $info = @getimagesize($source);
            // Very large images would exhaust shared-hosting memory; keep those as uploaded.
            if (! $info || $info[0] * $info[1] > 40_000_000) {
                return false;
            }

            $image = @imagecreatefromstring((string) file_get_contents($source));
            if (! $image) {
                return false;
            }

            if (! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }

            if (($info[2] ?? null) === IMAGETYPE_JPEG) {
                $image = self::applyExifRotation($image, $source);
            }

            $width = imagesx($image);
            if ($width > self::MAX_WIDTH) {
                $scaled = imagescale($image, self::MAX_WIDTH, -1, IMG_BICUBIC);
                if ($scaled) {
                    imagedestroy($image);
                    $image = $scaled;
                }
            }

            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagewebp($image, $target, self::WEBP_QUALITY);
            imagedestroy($image);

            if (! $ok || ! is_file($target) || filesize($target) === 0) {
                @unlink($target);

                return false;
            }

            return true;
        } catch (Throwable) {
            @unlink($target);

            return false;
        }
    }

    /** Phone photos are often stored sideways with an EXIF "rotate" flag. */
    private static function applyExifRotation(\GdImage $image, string $source): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    public static function delete(?string $path): void
    {
        // Only local files we created; remote (imported) URLs are left alone.
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..')) {
            File::delete(public_path($path));
        }
    }
}
