<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_user_can_sign_in_and_out(): void
    {
        $user = User::factory()->admin()->create(['email' => 'boss@example.com']);

        $this->post('/admin/login', ['email' => 'BOSS@example.com', 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->get('/admin')->assertOk()->assertSee('Launch checklist');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_user_are_rejected(): void
    {
        User::factory()->create(['email' => 'a@example.com']);
        User::factory()->inactive()->create(['email' => 'off@example.com']);

        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_can_set_up_two_factor_from_the_profile(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post('/admin/profile/two-factor')->assertRedirect('/admin/profile#two-factor');
        $this->get('/admin/profile')->assertOk()->assertSee('<svg', false)->assertSee('Turn on two-factor sign-in');

        $this->post('/admin/profile/two-factor/confirm', ['code' => Totp::code(session('2fa.setup'))])->assertRedirect('/admin/profile#two-factor');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->get('/admin/profile')->assertOk()->assertSee('Save these recovery codes');
    }
}
