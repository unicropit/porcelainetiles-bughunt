<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_and_viewer_cannot_open_admin_only_sections(): void
    {
        foreach ([User::factory()->sales()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/admin')->assertOk()->assertDontSee('Administration');

            foreach (['/admin/settings', '/admin/pages', '/admin/users', '/admin/users/create'] as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_admin_can_save_settings_and_they_show_on_the_site(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/settings/home', ['hero_title' => 'Fresh headline for dealers'])
            ->assertRedirect('/admin/settings/home');

        $this->get('/')->assertSee('Fresh headline for dealers');
    }

    public function test_settings_are_validated(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/settings/contact', ['email_sales' => 'not-an-email', 'map_embed_url' => 'https://evil.example/x'])
            ->assertSessionHasErrors(['email_sales', 'map_embed_url']);

        $this->actingAs($admin)->put('/admin/settings/nope', [])->assertNotFound();
    }

    public function test_admin_can_upload_and_remove_logo(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/brand', [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 100), 'favicon_background' => 'auto',
        ])->assertSessionHasNoErrors();

        $path = app(\App\Support\Settings::class)->get('logo');
        $this->assertStringStartsWith('uploads/branding/logo-', $path);
        $this->assertFileExists(public_path($path));

        $this->actingAs($admin)->put('/admin/settings/brand', ['remove_logo' => '1', 'favicon_background' => 'auto']);
        $this->assertNull(app(\App\Support\Settings::class)->get('logo'));
        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_admin_can_edit_a_page(): void
    {
        $this->seed(PageSeeder::class);
        $admin = User::factory()->admin()->create();
        $page = Page::where('slug', 'about')->first();

        $this->actingAs($admin)->put("/admin/pages/{$page->id}", [
            'title' => 'Who we are',
            'body' => '<p>New about text</p>',
            'is_published' => '1',
        ])->assertRedirect();

        $this->get('/about')->assertSee('Who we are')->assertSee('New about text');
    }

    public function test_admin_manages_users_but_cannot_remove_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Sales Person',
            'email' => 'Sales@Example.com',
            'role' => 'sales',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
            'is_active' => '1',
        ])->assertRedirect('/admin/users');

        $sales = User::where('email', 'sales@example.com')->firstOrFail();
        $this->assertSame('sales', $sales->role);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'viewer',
        ]);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->actingAs($admin)->delete("/admin/users/{$sales->id}")->assertRedirect('/admin/users');
        $this->assertModelMissing($sales);
    }

    public function test_profile_password_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/admin/profile', [
            'name' => 'Me', 'email' => $user->email,
            'current_password' => 'wrong', 'password' => 'newpass12345', 'password_confirmation' => 'newpass12345',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/admin/profile', [
            'name' => 'Me', 'email' => $user->email,
            'current_password' => 'password', 'password' => 'newpass12345', 'password_confirmation' => 'newpass12345',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpass12345', $user->fresh()->password));
    }
}
