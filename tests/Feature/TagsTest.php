<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\User;
use App\Support\Settings;
use App\Support\TagManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_tag_code_until_an_id_is_set(): void
    {
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com/gtm.js', false)->assertDontSee('fbevents.js', false);
    }

    public function test_admin_sets_tags_with_format_checks_and_the_change_is_audited(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/tags', ['tags_consent' => 'unless_declined', 'gtm_id' => 'GA-123', 'meta_pixel_id' => '12'])
            ->assertSessionHasErrors(['gtm_id', 'meta_pixel_id']);

        $this->actingAs($admin)->put('/admin/settings/tags', [
            'tags_consent' => 'unless_declined', 'gtm_id' => 'GTM-AB12CD', 'ga4_measurement_id' => 'G-TEST1234', 'google_in_gtm' => '1',
            'meta_pixel_id' => '123456789012345', 'clarity_id' => 'abcd1234',
            'custom_head_code' => '<script>window.customTag = 1;</script>', 'custom_code_hosts' => 'https://cdn.example.com',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(AuditLog::where('action', 'settings.updated')->where('description', 'like', '%gtm_id%')->exists());

        // GA4 is managed in GTM → not loaded a second time directly.
        $config = TagManager::config();
        $this->assertSame('GTM-AB12CD', $config['gtm']);
        $this->assertArrayNotHasKey('ga4', $config);

        auth()->logout();
        $page = $this->get('/')->assertOk()
            ->assertSee('"gtm":"GTM-AB12CD"', false)->assertSee('"meta":"123456789012345"', false)
            ->assertSee('<template id="ub-tags-head"><script>window.customTag = 1;</script></template>', false);
        $csp = $page->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://connect.facebook.net', $csp);
        $this->assertStringContainsString('https://cdn.example.com', $csp);
        $this->assertStringContainsString('https://www.clarity.ms', $csp);
    }

    public function test_strict_consent_shows_the_notice_and_server_events_respect_it(): void
    {
        Mail::fake();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1]), 'www.google-analytics.com/*' => Http::response('', 204)]);
        config(['services.meta_capi.token' => 'tok', 'services.ga4_mp.secret' => 'sec']);
        app(Settings::class)->put(['tags_consent' => 'after_consent', 'meta_pixel_id' => '123456789012345', 'meta_capi_enabled' => '1', 'ga4_measurement_id' => 'G-TEST1234', 'ga4_mp_enabled' => '1', 'tracking_enabled' => '0']);

        $this->get('/')->assertSee('data-consent', false)->assertSee('strict = true', false);

        // No consent yet → nothing sent from the server.
        $this->postJson('/inquiry/contact', ['contact' => 'buyer@example.com'] + $this->formGuard())->assertOk();
        Http::assertNothingSent();

        // With consent → both conversions go out with the lead reference as event ID.
        $this->withCredentials()->withUnencryptedCookies(['ub_consent' => 'yes', '_ga' => 'GA1.1.111.222'])
            ->postJson('/inquiry/contact', ['contact' => 'other@example.com'] + $this->formGuard())->assertOk();
        $lead = Lead::latest('id')->first();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'graph.facebook.com') && $r['data'][0]['event_id'] === $lead->reference
            && $r['data'][0]['user_data']['em'][0] === hash('sha256', 'other@example.com'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'mp/collect') && $r['client_id'] === '111.222');
        $this->assertSame(2, NotificationLog::where('event', 'conversion.lead')->where('status', 'sent')->count());
    }
}
