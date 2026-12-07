<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/**
 * "In use" pictures (the tile laid on a floor and on a wall) for the first products. Adds any catalogue
 * gallery image a product is missing and puts the gallery back in catalogue order. Images the owner
 * uploaded in the admin keep their place after the catalogue ones.
 */
return new class extends Migration
{
    private const PRODUCTS = ['statuario-dallas-silver', 'carrara-italian', 'jeff-lewis-black'];

    public function up(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/catalog.json')), true);
        $rows = collect($catalog['products'])->keyBy('slug');

        foreach (self::PRODUCTS as $slug) {
            $product = Product::where('slug', $slug)->first();
            $gallery = $rows[$slug]['gallery'] ?? [];
            if (! $product || ! $gallery) {
                continue;
            }

            $paths = array_column($gallery, 'path');
            foreach ($gallery as $position => $image) {
                $product->images()->firstOrCreate(['path' => $image['path']], ['alt' => $image['alt'], 'sort' => $position]);
            }

            foreach ($product->images()->get() as $image) {
                $position = array_search($image->path, $paths, true);
                $image->update(['sort' => $position === false ? count($paths) + $image->sort : $position]);
            }
        }
    }

    public function down(): void
    {
        // Content change only.
    }
};
