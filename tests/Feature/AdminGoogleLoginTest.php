<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'client-id', 'services.google.client_secret' => 'client-secret']);
    }

    private function fakeGoogle(string $email, bool $verified = true): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => Http::response(['email' => $email, 'email_verified' => $verified]),
        ]);
    }

    private function startGoogle(): string
    {
        $location = $this->get('/admin/login/google?remember=1')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString(urlencode(url('/auth/google/callback')), $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        return $query['state'];
    }

    public function test_button_shows_only_when_configured(): void
    {
        $this->get('/admin/login')->assertSee('Sign in with Google');

        config(['services.google.client_secret' => null]);
        $this->get('/admin/login')->assertDontSee('Sign in with Google');
        $this->get('/admin/login/google')->assertNotFound();
    }

    public function test_existing_admin_signs_in_with_google(): void
    {
        $user = User::factory()->admin()->create(['email' => 'boss@example.com']);
        $this->fakeGoogle('Boss@Example.com');

        $state = $this->startGoogle();
        $this->get('/auth/google/callback?code=abc&state='.$state)->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($r) => $r->url() === 'https://oauth2.googleapis.com/token' && $r['code'] === 'abc' && $r['client_secret'] === 'client-secret');
    }

    public function test_unknown_inactive_or_unverified_emails_are_rejected(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.com']);
        User::factory()->admin()->create(['email' => 'boss@example.com']);

        foreach ([['stranger@example.com', true], ['off@example.com', true], ['boss@example.com', false]] as [$email, $verified]) {
            $this->fakeGoogle($email, $verified);
            $state = $this->startGoogle();
            $this->get('/auth/google/callback?code=abc&state='.$state)
                ->assertRedirect('/admin/login')->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_wrong_state_is_rejected(): void
    {
        User::factory()->admin()->create(['email' => 'boss@example.com']);
        $this->fakeGoogle('boss@example.com');

        $this->startGoogle();
        $this->get('/auth/google/callback?code=abc&state=forged')->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_two_factor_still_applies(): void
    {
        $user = User::factory()->admin()->create(['email' => 'boss@example.com']);
        $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        $this->fakeGoogle('boss@example.com');

        $state = $this->startGoogle();
        $this->get('/auth/google/callback?code=abc&state='.$state)->assertRedirect('/admin/two-factor');
        $this->assertGuest();
    }
}
