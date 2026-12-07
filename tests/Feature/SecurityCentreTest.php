<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use App\Support\Advisories;
use App\Support\LeadScore;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityCentreTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::delete(Advisories::reportPath());
        parent::tearDown();
    }

    public function test_security_centre_shows_the_checklist_team_and_audit_log(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Owner']);
        AuditLog::create(['user_id' => $admin->id, 'action' => 'settings.updated', 'description' => 'Settings → contact: phone_primary', 'created_at' => now()]);

        $this->actingAs($admin)->get('/admin/security')->assertOk()
            ->assertSee('Security checklist')->assertSee('Every admin has two-factor set up')
            ->assertSee('Owner')->assertSee('Settings → contact: phone_primary');
        $this->actingAs(User::factory()->sales()->create())->get('/admin/security')->assertForbidden();
    }

    public function test_advisories_match_installed_versions_and_alert_once(): void
    {
        Mail::fake();
        $installed = Advisories::installed();
        $this->assertArrayHasKey('laravel/framework', $installed);
        $version = $installed['laravel/framework'];

        Http::fake(['packagist.org/*' => Http::response(['advisories' => [
            'laravel/framework' => [
                ['advisoryId' => 'PKSA-test-1', 'title' => 'Test hole', 'cve' => 'CVE-2026-0001', 'affectedVersions' => '>=1.0,<999.0', 'link' => 'https://example.com'],
                ['advisoryId' => 'PKSA-old', 'title' => 'Old hole', 'affectedVersions' => '<5.0'],
            ],
        ]])]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/security/advisories')->assertSessionHas('error');
        $report = Advisories::lastReport();
        $this->assertSame(['PKSA-test-1'], array_column($report['advisories'], 'id'));
        $this->assertSame($version, $report['advisories'][0]['version']);
        $this->assertSame(1, AuditLog::where('action', 'security.advisory')->count());

        Advisories::check();
        $this->assertSame(1, AuditLog::where('action', 'security.advisory')->count()); // same advisory → no new alert
        $this->actingAs($admin)->get('/admin/security')->assertSee('Test hole');
    }

    public function test_lead_score_points_and_thresholds_come_from_settings(): void
    {
        $this->assertSame('hot', LeadScore::temperature(60));
        app(Settings::class)->put(['score_hot' => '80', 'score_warm' => '40', 'score_lead' => '50']);
        $this->assertSame('warm', LeadScore::temperature(60));
        $this->assertSame([50, 50], array_slice(LeadScore::rules()['lead'], 1));
        $this->assertSame([25, 50], array_slice(LeadScore::rules()['contact_click'], 1));

        $customer = Customer::create(['name' => 'A', 'phone' => '9825012345', 'phone_key' => '9825012345', 'last_lead_at' => now()]);
        $customer->leads()->create(['reference' => 'X1', 'type' => 'contact', 'status' => 'new']);
        $this->assertSame(50, LeadScore::calculate($customer));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/settings/scoring')->assertOk()->assertSee('Suggested approach');
    }
}
