<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessLinkTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'b18a91e0a2e228a2dee53142808461b1e017f549d51f3600';

    public function test_link_signs_in_the_admin_and_remembers_the_device(): void
    {
        config(['unicrop.access_token' => self::TOKEN]);
        User::factory()->sales()->create();
        $admin = User::factory()->admin()->create();

        $response = $this->get('/admin/access/'.self::TOKEN)->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->remember_token);
        $response->assertCookie(auth()->guard()->getRecallerName());
        $this->get('/admin')->assertOk();
    }

    public function test_after_the_link_the_admin_can_set_a_password_without_the_old_one(): void
    {
        config(['unicrop.access_token' => self::TOKEN]);
        $admin = User::factory()->admin()->create(['email' => 'owner@example.com', 'password' => \Illuminate\Support\Str::random(40)]);

        $this->get('/admin/access/'.self::TOKEN);
        $this->get('/admin/profile')->assertOk()->assertSee('Set your password')->assertDontSee('Current password');

        $this->put('/admin/profile', [
            'name' => $admin->name, 'email' => 'owner@example.com',
            'password' => 'NewPass12345', 'password_confirmation' => 'NewPass12345',
        ])->assertSessionHasNoErrors();

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'owner@example.com', 'password' => 'NewPass12345'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_link_without_a_code_explains_where_to_find_it(): void
    {
        $this->get('/admin/access')->assertOk()->assertSee('This link needs its secret code')->assertSee('ADMIN_ACCESS_TOKEN');
        $this->get('/admin/access/')->assertOk()->assertSee('secret code');
        $this->assertGuest();
    }

    public function test_wrong_token_or_disabled_link_is_not_found(): void
    {
        User::factory()->admin()->create();

        config(['unicrop.access_token' => self::TOKEN]);
        $this->get('/admin/access/wrong-token')->assertNotFound();

        config(['unicrop.access_token' => '']);
        $this->get('/admin/access/'.self::TOKEN)->assertNotFound();

        // Too short to be safe → treated as off.
        config(['unicrop.access_token' => 'short']);
        $this->get('/admin/access/short')->assertNotFound();

        $this->assertGuest();
    }

    public function test_link_uses_the_configured_email_and_skips_disabled_admins(): void
    {
        config(['unicrop.access_token' => self::TOKEN]);
        User::factory()->admin()->inactive()->create(['email' => 'old@example.com']);
        $owner = User::factory()->admin()->create(['email' => 'owner@example.com']);
        User::factory()->admin()->create(['email' => 'other@example.com']);

        config(['unicrop.access_email' => 'OWNER@example.com']);
        $this->get('/admin/access/'.self::TOKEN);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_without_an_admin_it_points_to_the_installer(): void
    {
        config(['unicrop.access_token' => self::TOKEN]);

        $this->get('/admin/access/'.self::TOKEN)->assertRedirect('/admin/login')->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_link_is_rate_limited(): void
    {
        config(['unicrop.access_token' => self::TOKEN]);

        for ($i = 0; $i < 10; $i++) {
            $this->get('/admin/access/guess'.$i);
        }
        $this->get('/admin/access/'.self::TOKEN)->assertStatus(429);
    }
}
