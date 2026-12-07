<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Product;
use App\Models\SeasonBoost;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CampaignAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
    }

    public function test_admin_builds_a_regional_campaign_that_only_matching_visitors_see(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'statuario-dallas-silver')->firstOrFail();
        Banner::create(['headline' => 'Default hero slide', 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'name' => 'Gujarat Diwali', 'priority' => 50, 'states' => ['Gujarat'], 'cities_text' => '', 'countries_text' => 'in',
            'offer_text' => 'Festive dealer prices', 'recommended_product_ids' => [$product->id], 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $campaign = Campaign::sole();
        $this->assertSame(['IN'], $campaign->countries);
        $this->assertSame(['Gujarat'], $campaign->states);

        $this->actingAs($admin)->post('/admin/banners', [
            'campaign_id' => $campaign->id, 'headline' => 'Diwali offers for Gujarat dealers', 'theme' => 'dark', 'is_active' => '1',
            'cta_label' => 'See offers', 'cta_url' => '/products',
            'image_desktop' => UploadedFile::fake()->image('hero.jpg', 1440, 900),
        ])->assertRedirect("/admin/campaigns/{$campaign->id}/edit");
        $this->assertNotNull(Banner::where('campaign_id', $campaign->id)->value('image_desktop'));
        $this->actingAs($admin)->get('/admin/campaigns')->assertOk()->assertSee('Gujarat Diwali')->assertSee('Running');
        auth()->logout();

        $gujarat = ['CF-IPCountry' => 'IN', 'CF-Region' => 'Gujarat', 'CF-IPCity' => 'Surat', 'User-Agent' => 'Mozilla/5.0 Chrome/129'];
        $this->withHeaders($gujarat)->get('/')->assertOk()->assertSee('Diwali offers for Gujarat dealers')->assertDontSee('Default hero slide');
        $this->assertSame(1, $campaign->fresh()->views);

        $this->withHeaders(['CF-IPCountry' => 'IN', 'CF-Region' => 'Kerala', 'CF-IPCity' => 'Kochi'])->get('/')->assertSee('Default hero slide')->assertDontSee('Diwali offers');

        // An inquiry from a Gujarat visitor is credited to the campaign.
        $this->withHeaders($gujarat)->postJson('/inquiry/contact', ['contact' => '9825012345', 'country' => 'IN', 'product_id' => $product->id] + $this->formGuard())->assertOk();
        $this->assertSame($campaign->id, Lead::sole()->campaign_id);
        $this->assertSame(1, $campaign->fresh()->leads);
    }

    public function test_duplicate_is_switched_off_and_validation_limits_recommendations(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::create(['name' => 'Monsoon', 'priority' => 10, 'is_active' => true]);
        $campaign->banners()->create(['headline' => 'Anti-skid for the monsoon', 'is_active' => true]);

        $this->actingAs($admin)->post("/admin/campaigns/{$campaign->id}/duplicate");
        $copy = Campaign::whereKeyNot($campaign->id)->sole();
        $this->assertFalse($copy->is_active);
        $this->assertSame('Monsoon (copy)', $copy->name);
        $this->assertSame(1, $copy->banners()->count());

        $ids = Product::limit(5)->pluck('id')->all();
        $this->actingAs($admin)->put("/admin/campaigns/{$campaign->id}", ['name' => 'Monsoon', 'priority' => 10, 'recommended_product_ids' => $ids])
            ->assertSessionHasErrors('recommended_product_ids');
        $this->actingAs($admin)->put("/admin/campaigns/{$campaign->id}", ['name' => 'Monsoon', 'priority' => 10, 'time_from' => '25:00'])->assertSessionHasErrors('time_from');

        $sales = User::factory()->sales()->create();
        $this->actingAs($sales)->get('/admin/campaigns')->assertForbidden();
    }

    public function test_season_boosts_are_managed_in_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/season-boosts', ['name' => 'Diwali renovation', 'starts_md' => '09-15', 'ends_md' => '11-15', 'boost' => 25, 'category_ids' => [\App\Models\Category::first()->id], 'is_active' => '1'])
            ->assertRedirect('/admin/season-boosts');
        $this->assertTrue(SeasonBoost::sole()->isOn(now()->setDate(2026, 10, 20)));
        $this->actingAs($admin)->get('/admin/season-boosts')->assertOk()->assertSee('Diwali renovation');
        $this->actingAs($admin)->post('/admin/season-boosts', ['name' => 'Bad', 'starts_md' => '13-01', 'ends_md' => '01-01', 'boost' => 10])->assertSessionHasErrors('starts_md');
    }
}
