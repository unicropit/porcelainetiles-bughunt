<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\MissingPath;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\User;
use App\Models\Visit;
use App\Models\Visitor;
use App\Support\Backup;
use App\Support\ErrorAlert;
use App\Support\Retention;
use App\Support\Settings;
use App\Support\Uploads;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class LaunchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_search_engines_are_kept_out_until_go_live(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Sitemap:');
        $this->get('/')->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        app(Settings::class)->put(['allow_indexing' => '1']);

        // The private admin address is never published in robots.txt.
        $this->get('/robots.txt')->assertDontSee('/admin')->assertSee('Disallow: /install')->assertSee('Sitemap: ');
        $home = $this->get('/');
        $home->assertDontSee('noindex', false)->assertSee('<meta name="robots" content="index, follow', false);
        $this->assertFalse($home->headers->has('X-Robots-Tag'));

        // Private pages are never cached or indexed.
        $this->actingAs($this->admin)->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_admin_adds_redirects_and_old_addresses_forward(): void
    {
        $this->actingAs($this->admin)->post('/admin/redirects', ['lines' => implode("\n", [
            'https://unicropbiochem.com/About-Us/   /about',
            '/product-details.php?id=12 -> /products',
            '/old-contact, https://example.com/contact',
            '# comment lines are skipped',
            '/only-one-part',
            '/same /same',
        ])])->assertRedirect('/admin/redirects')->assertSessionHas('status', '3 redirects saved.')->assertSessionHasErrors('lines');

        $this->assertSame(['/about-us', '/old-contact', '/product-details.php?id=12'], Redirect::orderBy('from_path')->pluck('from_path')->all());
        auth()->logout();

        $this->get('/about-us/')->assertStatus(301)->assertRedirect(url('/about'));
        $this->get('/ABOUT-US')->assertStatus(301);
        $this->get('/product-details.php?id=12')->assertRedirect(url('/products'));
        $this->get('/old-contact')->assertRedirect('https://example.com/contact');
        $this->assertSame(2, Redirect::where('from_path', '/about-us')->value('hits'));

        // A different query or a POST is not redirected; the miss is remembered.
        $this->get('/product-details.php?id=99')->assertNotFound();
        $this->post('/old-contact')->assertStatus(405); // GET-only address (blog posts live at /{slug})
        $this->assertSame(1, MissingPath::where('path', '/product-details.php?id=99')->value('hits'));
        $this->get('/wp-login.php')->assertNotFound();
        $this->assertFalse(MissingPath::where('path', '/wp-login.php')->exists());

        $this->actingAs($this->admin)->get('/admin/redirects')->assertOk()
            ->assertSee('/product-details.php?id=99')->assertSee('/old-contact');

        // Adding the same old address again replaces its target.
        $this->post('/admin/redirects', ['lines' => '/old-contact /contact']);
        $this->assertSame('/contact', Redirect::where('from_path', '/old-contact')->value('to_url'));

        $redirect = Redirect::where('from_path', '/old-contact')->first();
        $this->delete("/admin/redirects/{$redirect->id}")->assertRedirect();
        $this->assertFalse(Redirect::whereKey($redirect->id)->exists());
    }

    public function test_missing_products_can_be_redirected_too(): void
    {
        Redirect::create(['from_path' => '/product/discontinued-item', 'to_url' => '/products']);
        $this->get('/product/discontinued-item')->assertStatus(301)->assertRedirect(url('/products'));
    }

    public function test_redirects_are_admin_only(): void
    {
        $sales = User::factory()->sales()->create();
        $this->actingAs($sales)->get('/admin/redirects')->assertForbidden();
        $this->actingAs($sales)->post('/admin/redirects', ['lines' => '/a /b'])->assertForbidden();
        $this->actingAs($sales)->post('/admin/system/backup')->assertForbidden();
    }

    public function test_uploaded_photos_become_resized_webp(): void
    {
        $path = Uploads::store(UploadedFile::fake()->image('big.jpg', 2400, 1200), 'test-webp', 'big');
        try {
            $this->assertStringEndsWith('.webp', $path);
            [$w, $h, $type] = getimagesize(public_path($path));
            $this->assertSame([Uploads::MAX_WIDTH, 800, IMAGETYPE_WEBP], [$w, $h, $type]);
        } finally {
            Uploads::delete($path);
            @rmdir(public_path('uploads/test-webp'));
        }

        $pdf = Uploads::store(UploadedFile::fake()->create('tds.pdf', 5, 'application/pdf'), 'test-webp', 'doc');
        $this->assertStringEndsWith('.pdf', $pdf);
        Uploads::delete($pdf);
        @rmdir(public_path('uploads/test-webp'));
    }

    public function test_backups_are_made_listed_and_downloaded(): void
    {
        $this->seed(CatalogSeeder::class);
        Product::first()->update(['name' => "O'Brien \"quoted\" name"]);

        $this->actingAs($this->admin)->post('/admin/system/backup')->assertRedirect()->assertSessionHas('status');
        $backups = Backup::list();
        $this->assertCount(1, $backups);

        $sql = gzdecode(file_get_contents(Backup::dir().'/'.$backups[0]['name']));
        $this->assertStringContainsString('CREATE TABLE "products"', $sql);
        $this->assertStringContainsString('INSERT INTO "products"', $sql);
        $this->assertStringContainsString("'O''Brien \"quoted\" name'", $sql);
        $this->assertStringNotContainsString('INSERT INTO "sessions"', $sql);

        // The SQL loads into an empty database.
        $pdo = new \PDO('sqlite::memory:');
        $pdo->exec($sql);
        $this->assertSame(Product::count(), (int) $pdo->query('select count(*) from products')->fetchColumn());

        $this->get('/admin/system/backup/'.$backups[0]['name'])->assertOk()->assertHeader('Content-Type', 'application/gzip');
        $this->get('/admin/system/backup/backup-20990101-000000.sql.gz')->assertNotFound();
        $this->get('/admin/system/backup/..%2F.env')->assertNotFound();

        // Only the newest N are kept.
        foreach (range(1, 3) as $i) {
            touch(Backup::dir()."/backup-2020010{$i}-000000.sql.gz", strtotime("2020-01-0{$i}"));
        }
        Backup::create(keep: 2);
        $this->assertCount(2, Backup::list());

        $this->get('/admin/system/uploads.zip')->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->get('/admin/system')->assertOk()->assertSee('Go-live checklist')->assertSee('Recent backup')->assertSee('Download');
    }

    public function test_daily_job_prunes_old_anonymous_history_and_backs_up(): void
    {
        $customer = Customer::create(['name' => 'Kept Customer', 'phone_key' => '9000000001']);
        $old = now()->subMonths(14);
        $anonOld = $this->visitor(null, $old);
        $anonRecent = $this->visitor(null, now()->subDays(3));
        $known = $this->visitor($customer->id, $old);

        $this->artisan('unicrop:daily')->assertExitCode(0);

        $this->assertFalse(Visitor::whereKey($anonOld->id)->exists());
        $this->assertTrue(Visitor::whereKey($anonRecent->id)->exists());
        $this->assertTrue(Visitor::whereKey($known->id)->exists());
        $this->assertSame(1, Event::where('visitor_id', $known->id)->count());
        $this->assertCount(1, Backup::list());
        $this->assertNotNull(\App\Support\DailyJob::lastRun());

        // Run again within the day: no second backup.
        $this->artisan('unicrop:daily')->assertExitCode(0);
        $this->assertCount(1, Backup::list());

        $this->assertSame(['visitors' => 0, 'visits' => 0, 'events' => 0], Retention::prune(13));
    }

    public function test_errors_are_emailed_once_an_hour(): void
    {
        config(['unicrop.test_error_alerts' => true, 'mail.default' => 'array']);
        app(Settings::class)->put(['error_alert_email' => 'dev@unicrop.test']);

        $e = new RuntimeException('Database went away');
        ErrorAlert::notify($e);
        ErrorAlert::notify($e);

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Database went away', $messages[0]->getOriginalMessage()->getSubject());
        $this->assertSame('dev@unicrop.test', $messages[0]->getOriginalMessage()->getTo()[0]->getAddress());
    }

    public function test_health_check_and_error_log(): void
    {
        $this->get('/up')->assertOk();

        $log = storage_path('logs/test-launch-'.Str::random(6).'.log');
        file_put_contents($log, "[2099-01-01 10:00:00] production.ERROR: Something broke {\"exception\":\"x\"}\n[2099-01-01 10:05:00] production.ERROR: Something broke\n[2099-01-01 10:06:00] production.INFO: fine\n");
        touch($log, time() + 60);
        try {
            $recent = \App\Support\ErrorLog::recent();
            $this->assertSame('Something broke', $recent[0]['message']);
            $this->assertSame(2, $recent[0]['count']);
            $this->actingAs($this->admin)->get('/admin/system')->assertSee('Something broke');
        } finally {
            @unlink($log);
        }
    }

    private function visitor(?int $customerId, $when): Visitor
    {
        $visitor = Visitor::create(['token' => Str::random(32), 'customer_id' => $customerId, 'first_seen_at' => $when, 'last_seen_at' => $when]);
        $visit = Visit::create(['visitor_id' => $visitor->id, 'started_at' => $when, 'last_activity_at' => $when]);
        Event::create(['ref' => (string) Str::ulid(), 'visitor_id' => $visitor->id, 'visit_id' => $visit->id, 'type' => 'page_view', 'path' => '/', 'created_at' => $when]);

        return $visitor;
    }
}
