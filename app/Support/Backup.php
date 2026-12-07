<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Database backups as gzipped .sql files in storage/app/backups (blocked from the web),
 * importable with hPanel → phpMyAdmin → Import. Written in plain PHP: shared hosting has no mysqldump.
 */
class Backup
{
    /** Framework tables that are safe to lose (cache, sessions, queue). */
    private const SKIP = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    private const ROWS_PER_INSERT = 200;

    public static function dir(): string
    {
        return (string) config('unicrop.backup_dir', storage_path('app/backups'));
    }

    /** @return array<int, array{name: string, size: int, time: int}> newest first */
    public static function list(): array
    {
        return collect(File::glob(self::dir().'/backup-*.sql.gz') ?: [])
            ->map(fn ($path) => ['name' => basename($path), 'size' => (int) filesize($path), 'time' => (int) filemtime($path)])
            ->sortByDesc('time')->values()->all();
    }

    public static function latestTime(): ?int
    {
        return self::list()[0]['time'] ?? null;
    }

    public static function path(string $name): ?string
    {
        if (! preg_match('/^backup-\d{8}-\d{6}\.sql\.gz$/', $name)) {
            return null;
        }
        $path = self::dir().'/'.$name;

        return is_file($path) ? $path : null;
    }

    /** Writes a new backup and removes the oldest beyond $keep. Returns the file name. */
    public static function create(int $keep = 7): string
    {
        File::ensureDirectoryExists(self::dir());
        @file_put_contents(self::dir().'/.htaccess', "Require all denied\n");

        $name = 'backup-'.now()->format('Ymd-His').'.sql.gz';
        $path = self::dir().'/'.$name;
        $gz = gzopen($path.'.part', 'wb6');
        if (! $gz) {
            throw new RuntimeException('Could not write to '.self::dir());
        }

        try {
            self::dump(fn (string $sql) => gzwrite($gz, $sql));
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($path.'.part');
            throw $e;
        }
        gzclose($gz);
        rename($path.'.part', $path);

        foreach (array_slice(self::list(), max(1, $keep)) as $old) {
            @unlink(self::dir().'/'.$old['name']);
        }

        return $name;
    }

    /** Streams the whole database as SQL statements to $write. */
    public static function dump(callable $write): void
    {
        $db = DB::connection();
        $driver = $db->getDriverName();
        $mysql = in_array($driver, ['mysql', 'mariadb'], true);
        $q = fn (string $id) => $mysql ? '`'.str_replace('`', '``', $id).'`' : '"'.str_replace('"', '""', $id).'"';

        $write('-- Website database backup, '.now()->toDateTimeString()."\n");
        $write('-- Restore: hPanel → Databases → phpMyAdmin → Import this file.'."\n\n");
        if ($mysql) {
            $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        }

        foreach (self::tables() as $table) {
            $write("DROP TABLE IF EXISTS {$q($table)};\n");
            $write(self::createStatement($table, $mysql).";\n");

            $columns = Schema::getColumnListing($table);
            if (! $columns) {
                continue;
            }
            $prefix = 'INSERT INTO '.$q($table).' ('.implode(', ', array_map($q, $columns)).') VALUES';
            $batch = [];
            $flush = function () use (&$batch, $prefix, $write) {
                if ($batch) {
                    $write($prefix."\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            };

            foreach (self::rows($table, $columns) as $row) {
                $row = (array) $row;
                $batch[] = '('.implode(', ', array_map(fn ($c) => self::literal($row[$c] ?? null), $columns)).')';
                if (count($batch) >= self::ROWS_PER_INSERT) {
                    $flush();
                }
            }
            $flush();
            $write("\n");
        }

        if ($mysql) {
            $write("SET FOREIGN_KEY_CHECKS=1;\n");
        }
    }

    /** @return array<int, string> */
    public static function tables(): array
    {
        $db = DB::connection();
        if (in_array($db->getDriverName(), ['mysql', 'mariadb'], true)) {
            $names = collect($db->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
                ->map(fn ($row) => array_values((array) $row)[0]);
        } else {
            $names = collect($db->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"))
                ->pluck('name');
        }

        return $names->reject(fn ($t) => in_array($t, self::SKIP, true))->sort()->values()->all();
    }

    private static function createStatement(string $table, bool $mysql): string
    {
        if ($mysql) {
            $row = (array) DB::selectOne('SHOW CREATE TABLE `'.str_replace('`', '``', $table).'`');

            return (string) ($row['Create Table'] ?? array_values($row)[1]);
        }

        return (string) DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->sql;
    }

    /** Rows in id order, fetched in chunks so big tracking tables don't exhaust memory. */
    private static function rows(string $table, array $columns): iterable
    {
        if (in_array('id', $columns, true)) {
            return DB::table($table)->lazyById(1000, 'id');
        }

        return DB::table($table)->orderBy($columns[0])->lazy(1000);
    }

    private static function literal(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => DB::getPdo()->quote((string) $value),
        };
    }

    /** Zips uploads/ (photos, logos, PDFs) into a temporary file for download. */
    public static function zipUploads(): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is not enabled (hPanel → PHP Configuration → Extensions → zip).');
        }

        $root = public_path('uploads');
        $zipPath = tempnam(sys_get_temp_dir(), 'uploads').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the zip file.');
        }

        $zip->addFromString('README.txt', "Photos, logos and PDFs from the website. Upload the uploads folder back into public_html to restore.\n");
        if (is_dir($root)) {
            foreach (File::allFiles($root, true) as $file) {
                $zip->addFile($file->getPathname(), 'uploads/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
        }
        $zip->close();

        return $zipPath;
    }
}
