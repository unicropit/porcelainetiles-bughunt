<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// SSH alternative to the web installer: php artisan unicrop:admin you@example.com
Artisan::command('unicrop:admin {email} {--name=Admin}', function (string $email) {
    $password = $this->secret('Password (min 10 characters)');

    if (strlen((string) $password) < 10) {
        $this->error('Password must be at least 10 characters.');

        return 1;
    }

    User::updateOrCreate(
        ['email' => strtolower($email)],
        ['name' => $this->option('name'), 'password' => $password, 'role' => User::ROLE_ADMIN, 'is_active' => true],
    );

    $this->info("Admin {$email} is ready.");
})->purpose('Create or reset an admin user');

// Housekeeping: lead scores, follow-up reminders, privacy clean-up and a daily database backup.
// Hostinger: hPanel → Advanced → Cron Jobs → run "php artisan unicrop:daily" every hour.
Artisan::command('unicrop:daily {--backup : Make a database backup even if one was made today}', function () {
    $this->info(\App\Support\DailyJob::summary(\App\Support\DailyJob::run((bool) $this->option('backup'))));
})->purpose('Refresh lead scores, send follow-up reminders, clean old tracking data and back up the database');

