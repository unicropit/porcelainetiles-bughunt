<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * One-time setup for hosting without SSH: generates APP_KEY, runs the
 * migrations and seeders, and creates the first admin user.
 */
class Installer
{
    /**
     * Opens the database connection for the browser-only setup. Tests swap
     * this for an in-memory database.
     *
     * @var (Closure(array): void)|null
     */
    public static ?Closure $connector = null;

    public static function envPath(): string
    {
        return config('unicrop.env_path') ?: base_path('.env');
    }

    public static function hasEnv(): bool
    {
        return is_file(self::envPath());
    }

    /**
     * The hosting account user (Hostinger: "u123456789"). Database names and
     * users on that account always start with it, which proves the person
     * filling in the form owns this hosting.
     */
    public static function hostingAccount(): ?string
    {
        $user = function_exists('posix_geteuid') && function_exists('posix_getpwuid')
            ? (posix_getpwuid(posix_geteuid())['name'] ?? null)
            : get_current_user();

        return is_string($user) && preg_match('/^u\d{5,}$/', $user) ? $user : null;
    }

    /**
     * Server checks that don't depend on .env.
     *
     * @return list<array{label: string, ok: bool, hint: string}>
     */
    public static function serverChecks(): array
    {
        return array_values(array_filter(self::checks(), fn ($c) => ! str_starts_with($c['label'], '.env')
            && ! str_starts_with($c['label'], 'INSTALL_TOKEN')
            && ! str_starts_with($c['label'], 'Database')));
    }

    /**
     * Browser-only setup: no .env yet. Checks the database details, writes
     * .env (with a fresh APP_KEY and secret sign-in link), installs and
     * returns the sign-in link.
     *
     * @param  array{db_database: string, db_username: string, db_password: ?string, db_host?: ?string}  $db
     * @param  array{name: string, email: string}  $admin
     */
    public static function runFresh(array $db, array $admin, string $appUrl, bool $secure): string
    {
        $account = self::hostingAccount();
        if ($account && (! str_starts_with($db['db_database'], $account.'_') || ! str_starts_with($db['db_username'], $account.'_'))) {
            throw new RuntimeException("On this hosting the database name and user start with \"{$account}_\" — copy them from hPanel → Databases.");
        }

        $host = ($db['db_host'] ?? null) ?: 'localhost';
        if (! in_array($host, ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('Use the database on this server (host "localhost").');
        }

        $connection = ['host' => $host, 'database' => $db['db_database'], 'username' => $db['db_username'], 'password' => (string) $db['db_password']];
        (self::$connector ?? self::mysqlConnector(...))($connection);

        $key = 'base64:'.base64_encode(random_bytes(32));
        $accessToken = bin2hex(random_bytes(24));
        // A private admin address instead of the default /admin (requirements 19.3).
        $adminPath = 'manage-'.bin2hex(random_bytes(4));

        self::writeEnv([
            'APP_KEY' => $key,
            'APP_URL' => $appUrl,
            'INSTALL_TOKEN' => bin2hex(random_bytes(16)),
            'ADMIN_ACCESS_TOKEN' => $accessToken,
            'ADMIN_ACCESS_EMAIL' => Str::lower($admin['email']),
            'ADMIN_PATH' => $adminPath,
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $host,
            'DB_DATABASE' => $connection['database'],
            'DB_USERNAME' => $connection['username'],
            'DB_PASSWORD' => $connection['password'],
            'SESSION_SECURE_COOKIE' => $secure ? 'true' : 'false',
        ]);

        config(['app.key' => $key, 'unicrop.access_token' => $accessToken, 'unicrop.access_email' => Str::lower($admin['email']), 'unicrop.admin_path' => $adminPath]);
        app()->forgetInstance('encrypter');

        self::run([...$admin, 'password' => Str::random(40)], (bool) ($db['wipe'] ?? false));

        return rtrim($appUrl, '/').'/'.$adminPath.'/access/'.$accessToken;
    }

    private static function mysqlConnector(array $c): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $c['host'],
            'database.connections.mysql.database' => $c['database'],
            'database.connections.mysql.username' => $c['username'],
            'database.connections.mysql.password' => $c['password'],
        ]);
        DB::purge('mysql');

        try {
            DB::connection('mysql')->getPdo();
        } catch (Throwable $e) {
            throw new RuntimeException('Could not connect to the database — check the name, user and password in hPanel → Databases. ('.Str::limit($e->getMessage(), 120).')');
        }
    }

    /**
     * Writes .env from .env.example with the given values.
     *
     * @param  array<string, string>  $values
     */
    public static function writeEnv(array $values, ?string $basePath = null): void
    {
        $basePath ??= base_path('.env.example');
        $template = is_file($basePath) ? file_get_contents($basePath) : '';

        foreach ($values as $key => $value) {
            $line = $key.'='.self::envValue($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            $template = preg_match($pattern, $template)
                ? preg_replace_callback($pattern, fn () => $line, $template)
                : rtrim($template).PHP_EOL.$line.PHP_EOL;
        }

        if (file_put_contents(self::envPath(), $template) === false) {
            throw new RuntimeException('Could not create the .env file — make sure public_html is writable (permission 755).');
        }
        @chmod(self::envPath(), 0640);
    }

    private static function envValue(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/@+=\-]+$/', $value)) {
            return $value;
        }

        // Single quotes are taken literally by the .env parser (passwords with $, #, spaces…).
        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    public static function isInstalled(): bool
    {
        return is_file(config('unicrop.install_lock'));
    }

    /**
     * Proof of ownership when .env already exists: its INSTALL_TOKEN if one is
     * set, otherwise the database password from .env.
     */
    public static function proofMode(): string
    {
        if ((string) config('unicrop.install_token') !== '') {
            return 'token';
        }

        return (string) config('database.connections.'.config('database.default').'.password') !== '' ? 'db_password' : 'none';
    }

    public static function proofMatches(?string $value): bool
    {
        return match (self::proofMode()) {
            'token' => self::tokenMatches($value),
            'db_password' => is_string($value) && hash_equals((string) config('database.connections.'.config('database.default').'.password'), $value),
            default => false,
        };
    }

    /**
     * Makes sure the secret admin link exists (adds ADMIN_ACCESS_TOKEN to .env
     * when missing) and returns the link.
     */
    public static function ensureAccessLink(string $appUrl, string $email): string
    {
        $token = (string) config('unicrop.access_token');

        if (strlen($token) < 32) {
            $token = bin2hex(random_bytes(24));
            self::writeEnv(['ADMIN_ACCESS_TOKEN' => $token, 'ADMIN_ACCESS_EMAIL' => Str::lower($email)], self::envPath());
            config(['unicrop.access_token' => $token, 'unicrop.access_email' => Str::lower($email)]);
        }

        return rtrim($appUrl, '/').'/'.config('unicrop.admin_path').'/access/'.$token;
    }

    public static function tokenMatches(?string $token): bool
    {
        $expected = (string) config('unicrop.install_token');

        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    /**
     * @return list<array{label: string, ok: bool, hint: string}>
     */
    public static function checks(): array
    {
        $checks = [
            [
                'label' => 'PHP 8.2 or newer (you have '.PHP_VERSION.')',
                'ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
                'hint' => 'hPanel → Advanced → PHP Configuration → choose PHP 8.2 or 8.3.',
            ],
        ];

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype', 'dom'] as $ext) {
            $checks[] = [
                'label' => "PHP extension: {$ext}",
                'ok' => extension_loaded($ext),
                'hint' => 'Enable it in hPanel → Advanced → PHP Configuration → PHP extensions.',
            ];
        }

        foreach (['.', 'storage', 'storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache', 'storage/logs', 'bootstrap/cache', 'uploads'] as $dir) {
            $checks[] = [
                'label' => 'Folder is writable: '.($dir === '.' ? 'website folder (public_html)' : $dir),
                'ok' => is_dir(base_path($dir)) && is_writable(base_path($dir)),
                'hint' => 'Create the folder if missing and set permission 755 in File Manager.',
            ];
        }

        $checks[] = [
            'label' => '.env file exists',
            'ok' => self::hasEnv(),
            'hint' => 'Copy .env.example to .env in File Manager and fill in the database details.',
        ];


        $checks[] = [
            'label' => 'Database connection ('.config('database.default').')',
            'ok' => self::databaseReachable(),
            'hint' => 'Check DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env (hPanel → Databases → MySQL).',
        ];

        return $checks;
    }

    public static function ready(): bool
    {
        return collect(self::checks())->every('ok');
    }

    public static function databaseReachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array{name: string, email: string, password: string}  $admin
     */
    /**
     * Tables left behind by the old seoCRM app (or any other app) in this
     * database. The new site can't install on top of them.
     *
     * @return list<string>
     */
    public static function leftoverTables(): array
    {
        try {
            $schema = DB::connection()->getSchemaBuilder();
            $old = ['projects', 'pillars', 'subpillars', 'keywords', 'keyword_reports', 'outlines', 'outline_items', 'blog', 'blogitem', 'api_blogs', 'admins'];
            $found = array_values(array_filter($old, fn ($t) => $schema->hasTable($t)));

            // A users table without our "role" column also belongs to an older app.
            if ($schema->hasTable('users') && ! $schema->hasColumn('users', 'role')) {
                $found[] = 'users (old format)';
            }
            if ($schema->hasTable('categories') && ! $schema->hasColumn('categories', 'icon')) {
                $found[] = 'categories (old format)';
            }

            return $found;
        } catch (Throwable) {
            return [];
        }
    }

    public static function run(array $admin, bool $wipe = false): void
    {
        if (empty(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
        }

        if (self::leftoverTables() && ! $wipe) {
            throw new RuntimeException('This database still has tables from the old website. Tick "Delete the old data and start fresh", or use a new empty database.');
        }

        // migrate:fresh drops every table in this database first (only when the owner ticked the box).
        Artisan::call($wipe ? 'migrate:fresh' : 'migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);

        User::updateOrCreate(
            ['email' => strtolower($admin['email'])],
            [
                'name' => $admin['name'],
                'password' => $admin['password'],
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        );

        file_put_contents(config('unicrop.install_lock'), 'Installed '.now()->toDateTimeString().PHP_EOL);
    }
}
