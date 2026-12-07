<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Reads the latest errors from storage/logs for Admin → System & updates. */
class ErrorLog
{
    /** @return array<int, array{time: string, level: string, message: string, count: int}> newest first */
    public static function recent(int $limit = 10): array
    {
        $files = collect(File::glob(storage_path('logs/*.log')) ?: [])->sortByDesc(fn ($f) => filemtime($f))->take(2);

        $entries = [];
        foreach ($files as $file) {
            $size = filesize($file);
            $handle = @fopen($file, 'r');
            if (! $handle) {
                continue;
            }
            // Only the tail: logs can grow large.
            fseek($handle, max(0, $size - 256 * 1024));
            $chunk = (string) stream_get_contents($handle);
            fclose($handle);

            preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $chunk, $m, PREG_SET_ORDER);
            foreach ($m as $match) {
                $message = mb_substr(trim(preg_replace('/\s*\{.*$/', '', $match[3])), 0, 300);
                $entries[] = ['time' => $match[1], 'level' => strtolower($match[2]), 'message' => $message];
            }
        }

        // Group repeats of the same message, newest first.
        return collect($entries)->sortByDesc('time')->groupBy('message')
            ->map(fn ($group) => $group->first() + ['count' => $group->count()])
            ->sortByDesc('time')->take($limit)->values()->all();
    }
}
