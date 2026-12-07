<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Imports the porcelain tile catalogue from database/data/catalog.json (the Porcious product
 * catalogue): categories, products, sizes (variants), images, specifications, packing, FAQs and
 * the product page sections.
 *
 * Safe to run again: existing categories and products (matched by slug) are
 * left untouched, so edits made in the admin are never overwritten.
 */
class CatalogSeeder extends Seeder
{
    public int $createdCategories = 0;

    public int $createdProducts = 0;

    public function run(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/catalog.json')), true);
        $categories = [];

        foreach ($catalog['categories'] as $i => $data) {
            $category = Category::firstOrCreate(['slug' => $data['slug']], [
                'name' => $data['name'],
                'icon' => $data['icon'],
                'blurb' => $data['blurb'],
                'description' => $data['description'] ?? null,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'sort' => ($i + 1) * 10,
                'is_active' => true,
            ]);
            $this->createdCategories += (int) $category->wasRecentlyCreated;
            $categories[$data['slug']] = $category;
        }

        foreach ($catalog['products'] as $row) {
            $category = $categories[$row['category']] ?? null;

            if (! $category || Product::where('slug', $row['slug'])->exists()) {
                continue;
            }

            $product = Product::create([
                'category_id' => $category->id,
                'is_active' => true,
            ] + array_intersect_key($row, array_flip([
                'name', 'slug', 'sku', 'form', 'short_description', 'description', 'composition', 'dosage', 'crops',
                'moq', 'image', 'is_featured', 'sort', 'meta_title', 'meta_description', 'faqs', 'sections',
            ])));

            foreach ($row['variants'] ?? [] as $position => $variant) {
                $product->variants()->create(['label' => $variant['label'], 'moq' => $variant['moq'] ?? null, 'sort' => $position]);
            }

            // Room photos and the other tile faces from the catalogue.
            foreach ($row['gallery'] ?? [] as $position => $image) {
                $product->images()->create(['path' => $image['path'], 'alt' => $image['alt'] ?? $product->name, 'sort' => $position]);
            }

            $this->createdProducts++;
        }
    }
}
