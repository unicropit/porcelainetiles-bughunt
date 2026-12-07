<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * Dropping every table can't run inside RefreshDatabase's transaction, so
 * this test migrates without one.
 */
class InstallerWipeTest extends TestCase
{
    use DatabaseMigrations;

    public function test_old_seocrm_tables_must_be_wiped_explicitly(): void
    {
        unlink($this->installLock);
        config(['unicrop.install_token' => 'right-token']);
        \Illuminate\Support\Facades\Schema::create('projects', fn ($t) => $t->id());
        \Illuminate\Support\Facades\DB::table('projects')->insert(['id' => 1]);

        $this->get('/install')->assertOk()->assertSee('still has the old website')->assertSee('projects');

        $this->post('/install', $this->form())->assertStatus(500)->assertSee('tables from the old website');
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('projects'));
        $this->assertFileDoesNotExist($this->installLock);

        $this->post('/install', $this->form(['wipe' => '1']))->assertOk()->assertSee('Your private admin link');
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('projects'));
        $this->assertSame('admin', User::where('email', 'owner@example.com')->value('role'));
        $this->assertSame(39, \App\Models\Product::count());
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'proof' => 'right-token',
            'name' => 'Owner',
            'email' => 'owner@example.com',
        ], $overrides);
    }
}
