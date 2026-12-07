<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\CityTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Starter cities and one city-page template per tile collection. Never overwrites admin edits. */
class CitySeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/cities.php');

        foreach ($data['cities'] as $i => [$name, $state, $delivery, $featured, $nearby]) {
            City::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'state' => $state, 'country' => 'IN', 'delivery_time' => $delivery,
                'is_featured' => $featured, 'is_active' => true, 'nearby' => $nearby, 'sort' => $i * 10,
            ]);
        }

        foreach ($data['templates'] as $categorySlug => [$keyword, $slug, $uses]) {
            $category = Category::where('slug', $categorySlug)->first();
            if (! $category || CityTemplate::where('category_id', $category->id)->orWhere('slug', $slug)->exists()) {
                continue;
            }
            CityTemplate::create([
                'category_id' => $category->id,
                'keyword' => $keyword,
                'slug' => $slug,
                'is_active' => true,
                'h1' => '{keyword} Supplier in {city}',
                'intros' => $data['intros'],
                'bodies' => array_map(fn ($b) => str_replace('{uses}', $uses, $b), $data['bodies']),
                'faqs' => $data['faqs'],
            ]);
        }
    }
}
