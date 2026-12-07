<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Lets an admin apply database updates from the browser after a deploy
 * (Hostinger shared hosting often has no SSH).
 */
class Updater
{
    /**
     * @return list<string> migration names not yet run
     */
    public static function pendingMigrations(): array
    {
        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            return [];
        }

        $files = $migrator->getMigrationFiles($migrator->paths() ?: [database_path('migrations')]);
        $ran = $migrator->getRepository()->getRan();

        return array_values(array_diff(array_keys($files), $ran));
    }

    public static function migrate(): string
    {
        Artisan::call('migrate', ['--force' => true]);
        Cache::flush();

        return trim(Artisan::output());
    }
}
