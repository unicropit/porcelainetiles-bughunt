<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    public function test_installer_is_hidden_once_installed(): void
    {
        $this->get('/install')->assertNotFound();
    }

    public function test_site_redirects_to_installer_until_installed(): void
    {
        unlink($this->installLock);

        $this->get('/')->assertRedirect('/install');
        $this->get('/admin')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Set up the website');
    }

    public function test_wrong_token_is_rejected(): void
    {
        unlink($this->installLock);
        config(['unicrop.install_token' => 'right-token']);

        $this->post('/install', $this->form(['proof' => 'wrong']))
            ->assertStatus(422)
            ->assertSee('does not match INSTALL_TOKEN');

        $this->assertFileDoesNotExist($this->installLock);
        $this->assertDatabaseMissing('users', ['email' => 'owner@example.com']);
    }

    public function test_install_without_configured_token_is_refused(): void
    {
        unlink($this->installLock);
        config(['unicrop.install_token' => '', 'database.connections.sqlite.password' => '']);

        $this->post('/install', $this->form(['proof' => '']))->assertStatus(422);
        $this->assertFileDoesNotExist($this->installLock);
    }

    public function test_installer_creates_admin_and_locks_itself(): void
    {
        unlink($this->installLock);
        config(['unicrop.install_token' => 'right-token']);
        $this->post('/install', $this->form())->assertOk()->assertSee('All set');

        $this->assertFileExists($this->installLock);
        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertDatabaseHas('pages', ['slug' => 'about']);

        $this->get('/install')->assertNotFound();
        $this->post('/install', $this->form())->assertNotFound();
    }

    public function test_password_is_optional_when_the_secret_link_is_configured(): void
    {
        unlink($this->installLock);
        config(['unicrop.install_token' => 'right-token', 'unicrop.access_token' => str_repeat('a1', 20)]);
        $this->post('/install', $this->form(['password' => '', 'password_confirmation' => '']))->assertOk()->assertSee('Your private admin link');

        $this->assertSame('admin', User::where('email', 'owner@example.com')->value('role'));
        $this->get('/admin/access/'.str_repeat('a1', 20))->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_browser_only_setup_writes_env_and_returns_a_private_link(): void
    {
        unlink($this->installLock);
        unlink($this->envFile); // no .env on the server yet
        $connected = null;
        \App\Support\Installer::$connector = function (array $c) use (&$connected) { $connected = $c; };

        $this->get('/install')->assertOk()->assertSee('Database name')->assertDontSee('Install token');

        $response = $this->post('/install', [
            'db_database' => 'u123_unicrop', 'db_username' => 'u123_admin', 'db_password' => 'p@ss w#rd$1',
            'name' => 'Owner', 'email' => 'Owner@Example.com',
        ])->assertOk()->assertSee('Your private admin link');

        $this->assertSame(['host' => 'localhost', 'database' => 'u123_unicrop', 'username' => 'u123_admin', 'password' => 'p@ss w#rd$1'], $connected);
        $this->assertFileExists($this->installLock);

        $env = \Dotenv\Dotenv::parse(file_get_contents($this->envFile));
        $this->assertSame('p@ss w#rd$1', $env['DB_PASSWORD']);
        $this->assertSame('u123_unicrop', $env['DB_DATABASE']);
        $this->assertStringStartsWith('base64:', $env['APP_KEY']);
        $this->assertSame(48, strlen($env['ADMIN_ACCESS_TOKEN']));
        $this->assertSame('owner@example.com', $env['ADMIN_ACCESS_EMAIL']);
        $this->assertMatchesRegularExpression('/^manage-[a-z0-9]+$/', $env['ADMIN_PATH']);
        $response->assertSee('/'.$env['ADMIN_PATH'].'/access/'.$env['ADMIN_ACCESS_TOKEN'], false);

        $this->assertSame('admin', User::where('email', 'owner@example.com')->value('role'));
        $this->get('/admin/access/'.$env['ADMIN_ACCESS_TOKEN'])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/install')->assertNotFound();
    }

    public function test_browser_setup_refuses_remote_databases_and_bad_input(): void
    {
        unlink($this->installLock);
        unlink($this->envFile);
        \App\Support\Installer::$connector = fn () => null;

        $this->post('/install', ['db_database' => 'x', 'db_username' => 'y', 'db_host' => 'evil.example.com', 'name' => 'A', 'email' => 'a@example.com'])
            ->assertStatus(422)->assertSee('host');
        $this->post('/install', ['db_database' => 'x;drop', 'db_username' => '', 'name' => '', 'email' => 'nope'])->assertStatus(422);

        $this->assertFileDoesNotExist($this->envFile);
        $this->assertFileDoesNotExist($this->installLock);
    }

    public function test_failed_database_connection_leaves_no_env_behind(): void
    {
        unlink($this->installLock);
        unlink($this->envFile);
        \App\Support\Installer::$connector = fn () => throw new \RuntimeException('Could not connect to the database');

        $this->post('/install', ['db_database' => 'u1_db', 'db_username' => 'u1_user', 'db_password' => 'x', 'name' => 'A', 'email' => 'a@example.com'])
            ->assertStatus(422)->assertSee('Could not connect');
        $this->assertFileDoesNotExist($this->envFile);
    }

    public function test_existing_env_without_token_uses_the_database_password_and_adds_the_link(): void
    {
        unlink($this->installLock);
        file_put_contents($this->envFile, "APP_NAME=Unicrop\nDB_PASSWORD=secret-db-pass\n");
        config(['unicrop.install_token' => '', 'unicrop.access_token' => '', 'database.connections.sqlite.password' => 'secret-db-pass']);

        $this->get('/install')->assertOk()->assertSee('Database password')->assertDontSee('Confirm password');

        $this->post('/install', $this->form(['proof' => 'wrong']))->assertStatus(422)->assertSee('not the database password');
        $this->assertFileDoesNotExist($this->installLock);

        $this->post('/install', $this->form(['proof' => 'secret-db-pass']))->assertOk()->assertSee('Your private admin link');

        $env = \Dotenv\Dotenv::parse(file_get_contents($this->envFile));
        $this->assertSame('secret-db-pass', $env['DB_PASSWORD'], 'existing .env values are kept');
        $this->assertSame(48, strlen($env['ADMIN_ACCESS_TOKEN']));
        $this->get('/admin/access/'.$env['ADMIN_ACCESS_TOKEN'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'proof' => 'right-token',
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => 'owner12345pass',
            'password_confirmation' => 'owner12345pass',
        ], $overrides);
    }
}
