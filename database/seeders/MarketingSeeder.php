<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\SeasonBoost;
use Illuminate\Database\Seeder;

/** Starter home banners and the Indian season calendar for recommendations. Only fills empty tables. */
class MarketingSeeder extends Seeder
{
    public function run(): void
    {
        if (! Banner::whereNull('campaign_id')->exists()) {
            $slides = [
                ['eyebrow' => 'Porcelain tile manufacturer · Morbi', 'headline' => 'Porcelain tiles, made in Morbi. Delivered across India.', 'text' => 'High gloss and matt glazed porcelain tiles and mosaics for dealers, builders and contractors. Pick designs, then get a factory price.', 'cta_label' => 'Explore collections', 'cta_url' => '/products', 'cta2_label' => 'Request a callback', 'cta2_url' => '/callback-request', 'image_desktop' => 'assets/tiles/porcious/statuario-dallas-gold-room-1.webp', 'image_alt' => 'Statuario Dallas Gold glossy porcelain tiles in a bedroom'],
                ['eyebrow' => '600 × 1200 mm high gloss', 'headline' => 'Marble, onyx and stone looks in glazed porcelain', 'text' => 'Statuario, Carrara, Calacatta, Onyx and more, with several random faces per design.', 'cta_label' => 'See glossy designs', 'cta_url' => '/products/polished-glazed-vitrified-tiles', 'image_desktop' => 'assets/tiles/porcious/clover-gold-room-1.webp', 'image_alt' => 'Clover Gold glossy porcelain tiles'],
                ['eyebrow' => 'For dealers & builders', 'headline' => 'Factory-direct prices, full truck or mixed loads', 'text' => 'Send one inquiry with the designs and area — we reply with a delivered price for your city.', 'cta_label' => 'Send an inquiry', 'cta_url' => '/contact', 'theme' => 'light', 'image_desktop' => 'assets/tiles/porcious/jeff-lewis-black-room-1.webp', 'image_alt' => 'Jeff Lewis Black and White tiles in a reception lobby'],
            ];
            foreach ($slides as $i => $slide) {
                if (! is_file(base_path($slide['image_desktop']))) {
                    $slide['image_desktop'] = null;
                }
                Banner::create($slide + ['theme' => 'dark', 'is_active' => true, 'sort' => ($i + 1) * 10]);
            }
        }

        if (! SeasonBoost::exists()) {
            $ids = fn (array $slugs) => Category::whereIn('slug', $slugs)->pluck('id')->all() ?: null;
            SeasonBoost::create(['name' => 'Diwali renovation season', 'starts_md' => '09-15', 'ends_md' => '11-15', 'boost' => 25, 'is_active' => true,
                'category_ids' => $ids(['polished-glazed-vitrified-tiles', 'porcelain-slabs', 'double-charge-vitrified-tiles'])]);
            SeasonBoost::create(['name' => 'Monsoon: anti-skid outdoor & parking', 'starts_md' => '06-01', 'ends_md' => '09-15', 'boost' => 25, 'is_active' => true,
                'category_ids' => $ids(['outdoor-parking-tiles', 'full-body-porcelain-tiles'])]);
            SeasonBoost::create(['name' => 'Summer construction peak', 'starts_md' => '02-15', 'ends_md' => '05-31', 'boost' => 15, 'is_active' => true,
                'category_ids' => $ids(['glazed-vitrified-tiles', 'ceramic-wall-tiles', 'wood-look-plank-tiles'])]);
        }
    }
}
