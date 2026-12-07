<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\IntegrityMonitor;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed([CatalogSeeder::class, PageSeeder::class]);
    }

    private int $ip = 1;

    private function contact(array $extra = [], array $guard = []): \Illuminate\Testing\TestResponse
    {
        // A different address per call, so the per-minute form limit doesn't interfere.
        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$this->ip++])->post('/enquiry', array_merge([
            'type' => 'contact', 'name' => 'Ravi Patel', 'phone' => '9825012345', 'message' => 'Need a price for 200 L.',
        ], $guard ?: $this->formGuard(), $extra));
    }

    public function test_bot_submissions_are_filed_as_spam_with_the_reason(): void
    {
        $cases = [
            'JavaScript check missing' => [[], ['_ts' => \App\Support\SpamGuard::token(time() - 10), 'website' => '']],
            'Hidden field filled in' => [['website' => 'http://x.ru'], []],
            'Link or code in the name' => [['name' => 'Buy cheap http://spam.xyz'], []],
            'Code or HTML in the message' => [['message' => 'Hi <script>alert(1)</script>'], []],
            'Too many links' => [['message' => 'see http://a.com http://b.com http://c.com and www.d.com'], []],
            'Spam words' => [['message' => 'We offer SEO services and backlinks for your site'], []],
        ];
        foreach ($cases as $expected => [$extra, $guard]) {
            $this->contact($extra, $guard)->assertRedirect()->assertSessionHas('form_ok');
            $lead = Lead::latest('id')->first();
            $this->assertSame('spam', $lead->status, $expected);
            $this->assertStringContainsString(strtok($expected, ' '), $lead->spam_reason, $expected);
        }

        // An automated client (curl) is spam even with valid hidden fields.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->withHeader('User-Agent', 'curl/8.4')->post('/enquiry', ['type' => 'contact', 'name' => 'X', 'phone' => '9825012345', 'message' => 'hi'] + $this->formGuard());
        $this->assertStringStartsWith('Automated client', Lead::latest('id')->value('spam_reason'));
        $this->flushHeaders();

        // A real person still gets through, and spam never emails the team.
        $this->contact()->assertSessionHas('form_ok');
        $this->assertSame('new', Lead::latest('id')->value('status'));
        $this->actingAs(User::factory()->admin()->create())->get('/admin/leads?status=spam')->assertOk()->assertSee('JavaScript check missing');
    }

    public function test_one_address_can_send_only_a_limited_number_per_day(): void
    {
        foreach (range(1, \App\Support\SpamGuard::DAILY_LIMIT) as $i) {
            Lead::create(['reference' => 'T'.$i, 'type' => 'contact', 'status' => 'new', 'name' => 'X', 'ip_hash' => hash('sha256', '10.9.9.9'.config('app.key'))]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->post('/enquiry', ['type' => 'contact', 'name' => 'Ravi', 'phone' => '9825012345', 'message' => 'Price please'] + $this->formGuard())->assertRedirect();
        $this->assertStringContainsString('forms from one address today', Lead::latest('id')->value('spam_reason'));
    }

    public function test_turnstile_blocks_failed_checks_when_switched_on(): void
    {
        app(Settings::class)->put(['turnstile_site_key' => 'site-key', 'turnstile_secret_key' => 'secret-key']);
        $this->get('/contact')->assertSee('class="cf-turnstile" data-sitekey="site-key"', false)->assertSee('challenges.cloudflare.com/turnstile', false);

        // Cloudflare says yes only for the token its widget put in the form.
        Http::fake(fn ($request) => Http::response(['success' => $request['response'] === 'token']));
        $this->contact()->assertSessionHasErrors('form');
        $this->assertSame(0, Lead::count());

        $this->contact(['cf-turnstile-response' => 'token'])->assertSessionHasNoErrors()->assertSessionHas('form_ok');
        $this->assertSame([null, 'new'], [Lead::sole()->spam_reason, Lead::sole()->status]);
    }

    public function test_admin_html_is_cleaned_of_scripts(): void
    {
        $dirty = '<p onclick="steal()">Good <strong>text</strong></p><script>steal()</script><img src="x" onerror="steal()"><a href="javascript:steal()">link</a><iframe src="https://evil.test"></iframe>';
        $clean = HtmlSanitizer::clean($dirty);
        $this->assertSame('<p>Good <strong>text</strong></p><img src="x"><a>link</a>', $clean);

        $product = Product::first();
        $product->update(['description' => $dirty]);
        $this->assertStringNotContainsString('script', $product->fresh()->description);
        Page::where('slug', 'about')->update(['body' => $dirty]); // raw write (e.g. old data) ...
        $this->get('/about')->assertOk(); // ... still renders; the clean-up migration fixes stored HTML
        $this->assertSame('3 × 5 & more', HtmlSanitizer::clean('3 × 5 & more')); // plain text untouched
    }

    public function test_pages_send_a_content_security_policy(): void
    {
        $csp = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertFalse($this->getJson('/search/suggest?q=humic')->headers->has('Content-Security-Policy'));
    }

    public function test_new_sign_in_place_emails_the_admin(): void
    {
        $user = User::factory()->admin()->create(['email' => 'boss@unicrop.test', 'password' => 'correct-horse-9', 'last_login_ip_hash' => 'somewhere-else']);
        $this->post('/admin/login', ['email' => 'boss@unicrop.test', 'password' => 'correct-horse-9'])->assertRedirect();
        Mail::assertSentCount(1);
        $this->assertNotSame('somewhere-else', $user->fresh()->last_login_ip_hash);

        auth()->logout();
        $this->post('/admin/login', ['email' => 'boss@unicrop.test', 'password' => 'correct-horse-9']);
        Mail::assertSentCount(1); // same place again: no email
    }

    public function test_tamper_alarm_finds_injected_files_and_quarantines_scripts_in_uploads(): void
    {
        $keep = is_file(IntegrityMonitor::baselinePath()) ? file_get_contents(IntegrityMonitor::baselinePath()) : null;
        $shell = public_path('uploads/cache-'.uniqid().'.php');
        $fakeImage = public_path('uploads/photo-'.uniqid().'.jpg');
        $injected = app_path('Support/Zz'.uniqid().'Helper.php');
        try {
            IntegrityMonitor::accept();
            file_put_contents($shell, '<?php system($_GET["c"]);');
            file_put_contents($fakeImage, "\xFF\xD8\xFF<?php eval(\$_POST['x']);");
            file_put_contents($injected, '<?php eval(base64_decode($_POST["p"]));');

            $report = IntegrityMonitor::check(notify: false);

            $this->assertSame('alert', $report['status']);
            $this->assertContains(str_replace(base_path().'/', '', $injected), $report['added']);
            $this->assertNotEmpty(array_filter($report['suspicious'], fn ($s) => str_contains($s, basename($injected))));
            $this->assertContains('uploads/'.basename($shell), $report['quarantined']);
            $this->assertContains('uploads/'.basename($fakeImage), $report['quarantined']);
            $this->assertCount(2, $report['quarantined'], 'Real photos must never be quarantined');
            $this->assertFileDoesNotExist($shell);
            $this->assertFileDoesNotExist($fakeImage);

            $this->actingAs(User::factory()->admin()->create())->get('/admin/system')->assertOk()->assertSee('Changes found')->assertSee(basename($injected));
        } finally {
            @unlink($shell); @unlink($fakeImage); @unlink($injected);
            foreach ([$shell, $fakeImage] as $made) {
                File::delete(File::glob(storage_path('app/quarantine/*-uploads__'.basename($made))));
            }
            $keep !== null ? file_put_contents(IntegrityMonitor::baselinePath(), $keep) : @unlink(IntegrityMonitor::baselinePath());
            @unlink(IntegrityMonitor::reportPath());
        }
    }
}
