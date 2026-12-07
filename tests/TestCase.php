<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $installLock;

    protected string $envFile;

    protected string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        // Every test runs as an installed site unless it removes this file.
        $this->installLock = tempnam(sys_get_temp_dir(), 'unicrop-lock-');
        // Tests never read or write the real .env; by default one "exists".
        $this->envFile = tempnam(sys_get_temp_dir(), 'unicrop-env-');
        // Backups and the daily-job marker go to a throwaway folder.
        $this->backupDir = sys_get_temp_dir().'/unicrop-backups-'.bin2hex(random_bytes(4)).'/backups';
        config(['unicrop.install_lock' => $this->installLock, 'unicrop.env_path' => $this->envFile, 'unicrop.backup_dir' => $this->backupDir]);
        // Two-factor sign-in has its own tests (TwoFactorTest); elsewhere team members sign in with a password only.
        config(['unicrop.settings.security.fields.require_2fa.default' => '0']);
    }

    /** Hidden anti-bot fields as a real browser sends them (see App\Support\SpamGuard). */
    protected function formGuard(int $age = 10): array
    {
        $token = \App\Support\SpamGuard::token(time() - $age);

        return ['_ts' => $token, '_js' => \App\Support\SpamGuard::jsProof($token), 'website' => ''];
    }

    protected function tearDown(): void
    {
        @unlink($this->installLock);
        @unlink($this->envFile);
        \App\Support\Installer::$connector = null;
        \Illuminate\Support\Facades\File::deleteDirectory(dirname($this->backupDir));

        parent::tearDown();
    }
}
