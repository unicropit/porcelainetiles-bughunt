<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admins_manage_the_catalogue(): void
    {
        $sales = User::factory()->sales()->create();

        foreach (['/admin/products', '/admin/products/create', '/admin/categories', '/admin/system'] as $url) {
            $this->actingAs($sales)->get($url)->assertForbidden();
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_product_list_filters(): void
    {
        $wood = Category::where('slug', 'glazed-vitrified-tiles')->first();
        Product::where('slug', 'livana-grey')->update(['is_active' => false]);

        $this->actingAs($this->admin)->get("/admin/products?category={$wood->id}")
            ->assertOk()->assertSee('Parker Gris')->assertDontSee('Statuario Dallas Silver');
        $this->actingAs($this->admin)->get('/admin/products?status=hidden')
            ->assertOk()->assertSee('Livana Grey')->assertDontSee('Parker Gris');
    }

    public function test_admin_creates_product_with_packs_photos_and_documents(): void
    {
        $category = Category::where('slug', 'glazed-vitrified-tiles')->first();

        $response = $this->actingAs($this->admin)->post('/admin/products', [
            'name' => 'Onyx Blue 60',
            'category_id' => $category->id,
            'form' => 'matt',
            'short_description' => 'Matt porcelain tile',
            'is_active' => '1',
            'is_featured' => '1',
            'variants' => [['label' => '600 × 600 mm', 'moq' => '200 boxes'], ['label' => ''], ['label' => '600 × 1200 mm']],
            'image' => UploadedFile::fake()->image('main.jpg', 600, 600),
            'gallery' => [UploadedFile::fake()->image('g1.jpg'), UploadedFile::fake()->image('g2.png')],
            'documents' => [['title' => 'TDS', 'type' => 'tds', 'file' => UploadedFile::fake()->create('tds.pdf', 120, 'application/pdf')]],
        ]);

        $product = Product::where('slug', 'onyx-blue-60')->firstOrFail();
        $response->assertRedirect("/admin/products/{$product->id}/edit");

        $this->assertSame(['600 × 600 mm', '600 × 1200 mm'], $product->variants->pluck('label')->all());
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(1, $product->documents()->count());
        $this->assertFileExists(public_path($product->image));

        $this->get('/products/glazed-vitrified-tiles/onyx-blue-60')->assertOk()->assertSee('600 × 600 mm')->assertSee('TDS');

        // Remove gallery + document, change packs.
        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", [
            'name' => 'Onyx Blue 60',
            'category_id' => $category->id,
            'is_active' => '1',
            'variants' => [['label' => '800 × 800 mm']],
            'remove_images' => $product->images->pluck('id')->all(),
            'remove_documents' => $product->documents->pluck('id')->all(),
            'remove_image' => '1',
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame(['800 × 800 mm'], $product->variants->pluck('label')->all());
        $this->assertSame(0, $product->images()->count());
        $this->assertSame(0, $product->documents()->count());
        $this->assertNull($product->image);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');
        $this->assertModelMissing($product);
    }

    public function test_product_validation(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', [
            'name' => 'Ultra Gold',
            'slug' => 'parker-nero',
            'category_id' => 999,
            'form' => 'plasma',
            'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors(['slug', 'category_id', 'form', 'image']);
    }

    public function test_categories_crud_and_delete_protection(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', [
            'name' => 'Seed Treatment', 'icon' => 'marble', 'blurb' => 'Protect seeds', 'is_active' => '1',
        ])->assertRedirect('/admin/categories');

        $new = Category::where('slug', 'seed-treatment')->firstOrFail();
        $this->get('/products/seed-treatment')->assertOk()->assertSee('Protect seeds');

        $this->actingAs($this->admin)->delete("/admin/categories/{$new->id}")->assertRedirect('/admin/categories');
        $this->assertModelMissing($new);

        $wood = Category::where('slug', 'glazed-vitrified-tiles')->first();
        $this->actingAs($this->admin)->delete("/admin/categories/{$wood->id}")->assertSessionHasErrors('category');
        $this->assertModelExists($wood);
    }

    public function test_system_page_runs_updates_and_import(): void
    {
        $this->actingAs($this->admin)->get('/admin/system')->assertOk()->assertSee('Up to date');
        $this->actingAs($this->admin)->post('/admin/system/migrate')->assertSessionHas('status', 'Database is up to date.');

        Product::where('slug', 'calacatta-diamond')->delete();
        $this->actingAs($this->admin)->post('/admin/system/import-catalog')
            ->assertSessionHas('status', fn ($s) => str_contains($s, '1 new tiles'));
        $this->assertTrue(Product::where('slug', 'calacatta-diamond')->exists());
    }

    public function test_system_page_works_before_the_catalogue_tables_exist(): void
    {
        // Simulate a Phase 1 database that hasn't run the later updates yet.
        $steps = 0;
        while (\Illuminate\Support\Facades\Schema::hasTable('products')) {
            \Illuminate\Support\Facades\Artisan::call('migrate:rollback', ['--step' => 1]);
            $steps++;
        }
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('products'));

        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Database update needed');
        $this->get('/')->assertOk();
        $this->actingAs($this->admin)->get('/admin/system')->assertOk()->assertSee($steps.' pending');

        $this->actingAs($this->admin)->post('/admin/system/migrate')->assertSessionHas('status');
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('products'));
    }
}
