<?php

namespace Tests\Feature;

use App\Support\Updater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AutoUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        @unlink(storage_path('app/auto-update-applied'));
        @unlink(storage_path('app/auto-update-failed'));
        parent::tearDown();
    }

    public function test_first_visit_after_a_deploy_applies_database_updates(): void
    {
        config(['unicrop.auto_update_in_tests' => true]);
        @unlink(storage_path('app/auto-update-applied'));

        // A "deploy" that brought a database update which hasn't run yet.
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
        $this->assertNotEmpty(Updater::pendingMigrations());

        $this->get('/')->assertOk();

        $this->assertSame([], Updater::pendingMigrations());
        $this->assertFileExists(storage_path('app/auto-update-applied'));

        // Nothing to do on later visits.
        $this->get('/products')->assertOk();
    }

    public function test_it_can_be_switched_off(): void
    {
        config(['unicrop.auto_update_in_tests' => true, 'unicrop.auto_update' => false]);
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);

        $this->get('/up');
        $this->assertNotEmpty(Updater::pendingMigrations());
    }
}
