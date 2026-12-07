<?php

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SeasonBoost;
use Database\Seeders\BlogSeeder;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Real product catalogue (Porcious): 29 glazed porcelain designs and 10 mosaics with the catalogue's
 * images, sizes, surfaces, technical data and packing replace the 33 placeholder designs.
 *
 * - Placeholder products are removed; leads, quotations and links keep the product name.
 * - Collections that are now empty are hidden and their addresses redirect.
 * - Banners and blog posts that still used placeholder swatches get catalogue room photos.
 * Runs by itself on the first visit after the deploy. Does nothing on a fresh install.
 */
return new class extends Migration
{
    private const OLD_PRODUCTS = [
        'statuario-bianco-tiles', 'calacatta-gold-tiles', 'carrara-grey-tiles', 'onyx-crema-tiles',
        'nero-marquina-tiles', 'armani-grey-tiles', 'concrete-grey-tiles', 'travertino-beige-tiles',
        'terrazzo-ivory-tiles', 'sandstone-carving-tiles', 'rustic-slate-charcoal-tiles', 'crema-marfil-satin-tiles',
        'statuario-venato-slab', 'calacatta-viola-book-match-slab', 'pietra-grey-slab', 'invisible-grey-lappato-slab',
        'oak-natural-plank', 'walnut-brown-plank', 'ash-grey-plank', 'teak-honey-plank',
        'salt-pepper-full-body-tiles', 'ivory-nano-full-body-tiles', 'charcoal-full-body-matt-tiles', 'crema-pearl-double-charge-tiles',
        'galaxy-black-double-charge-tiles', 'silver-grey-double-charge-tiles', 'stone-grey-20-mm-paver', 'wood-deck-20-mm-paver',
        'heavy-duty-parking-tile', 'anti-skid-bathroom-floor-tiles', 'moroccan-blue-kitchen-wall-tile', 'bianco-marble-bathroom-wall-tile',
        'stone-brick-elevation-tile',
    ];

    /** Text fingerprints of the placeholder collection descriptions (replaced only if never edited). */
    private const OLD_CATEGORY_TEXT = [
        'polished-glazed-vitrified-tiles' => '127bc26cbbeeb522c4d7eeb51125f6a5',
        'glazed-vitrified-tiles' => 'bc1310a5bc5411089a0bfeaf7424a508',
    ];

    /** Placeholder swatch → catalogue photo, for banners and blog posts. */
    public const PHOTOS = [
        'assets/tiles/statuario-bianco-tiles.svg' => 'assets/tiles/porcious/statuario-dallas-gold-room-1.webp',
        'assets/tiles/calacatta-gold-tiles.svg' => 'assets/tiles/porcious/carrara-italian-room-1.webp',
        'assets/tiles/oak-natural-plank.svg' => 'assets/tiles/porcious/jeff-lewis-black-room-1.webp',
        'assets/tiles/statuario-venato-slab.svg' => 'assets/tiles/porcious/clover-gold-room-1.webp',
        'assets/tiles/pietra-grey-slab.svg' => 'assets/tiles/porcious/stucco-charcoal-room-1.webp',
        'assets/tiles/invisible-grey-lappato-slab.svg' => 'assets/tiles/porcious/vetro-onice-room-1.webp',
        'assets/tiles/stone-grey-20-mm-paver.svg' => 'assets/tiles/porcious/stucco-grey-room-1.webp',
    ];

    public function up(): void
    {
        $old = Product::whereIn('slug', self::OLD_PRODUCTS)->with('category:id,slug')->get(['id', 'slug', 'category_id']);
        if ($old->isEmpty() && ! Category::exists()) {
            return; // fresh install: the installer imports the catalogue
        }

        DB::transaction(function () use ($old) {
            // 1. New catalogue (adds what is missing; never overwrites admin edits).
            (new CatalogSeeder)->run();
            $catalog = json_decode(file_get_contents(database_path('data/catalog.json')), true);
            foreach ($catalog['categories'] as $data) {
                $category = Category::where('slug', $data['slug'])->first();
                $original = self::OLD_CATEGORY_TEXT[$data['slug']] ?? null;
                if ($category && $original && BlogSeeder::fingerprint((string) $category->getRawOriginal('description')) === $original) {
                    $category->update(collect($data)->only(['blurb', 'description', 'meta_title', 'meta_description'])->all());
                }
                $category?->update(['is_active' => true]);
            }

            // 2. Placeholder designs go; their addresses redirect to the collection (or all products).
            foreach ($old as $product) {
                $to = in_array($product->category?->slug, ['polished-glazed-vitrified-tiles', 'glazed-vitrified-tiles'], true) ? '/products/'.$product->category->slug : '/products';
                Redirect::updateOrCreate(['from_path' => Redirect::normalize($product->url())], ['to_url' => $to]);
                Redirect::updateOrCreate(['from_path' => Redirect::normalize('/product/'.$product->slug)], ['to_url' => $to]);
            }
            foreach ($old->pluck('id')->chunk(200) as $ids) {
                foreach (['lead_items', 'quotation_items', 'tracked_links', 'events'] as $table) {
                    DB::table($table)->whereIn('product_id', $ids)->update(['product_id' => null]);
                }
                Product::whereIn('id', $ids)->each(fn (Product $p) => $p->delete()); // variants, images, documents cascade
            }

            // 3. Collections left without products are hidden; their pages redirect to all products.
            $keep = array_column($catalog['categories'], 'slug');
            foreach (Category::whereNotIn('slug', $keep)->whereDoesntHave('products', fn ($q) => $q->where('is_active', true))->get() as $category) {
                $category->update(['is_active' => false]);
                Redirect::updateOrCreate(['from_path' => Redirect::normalize('/products/'.$category->slug)], ['to_url' => '/products']);
            }

            // 4. Photos instead of swatches.
            foreach (self::PHOTOS as $svg => $photo) {
                Banner::where('image_desktop', $svg)->update(['image_desktop' => $photo]);
                BlogPost::where('image', $svg)->update(['image' => $photo]);
            }
            $visible = Product::pluck('id')->all();
            foreach (BlogPost::whereNotNull('related_product_ids')->get() as $post) {
                $ids = array_values(array_intersect(array_map('intval', (array) $post->related_product_ids), $visible));
                $post->forceFill(['related_product_ids' => $ids ?: null])->saveQuietly();
            }

            // 5. Seasons point at collections that still exist.
            $pgvt = Category::where('slug', 'polished-glazed-vitrified-tiles')->value('id');
            $gvt = Category::where('slug', 'glazed-vitrified-tiles')->value('id');
            $mosaic = Category::where('slug', 'porcelain-mosaic-tiles')->value('id');
            $active = Category::where('is_active', true)->pluck('id')->all();
            foreach (SeasonBoost::all() as $boost) {
                $ids = array_values(array_intersect(array_map('intval', (array) $boost->category_ids), $active));
                if (! $ids) {
                    $ids = array_values(array_filter(str_contains(strtolower($boost->name), 'monsoon') ? [$gvt] : [$gvt, $mosaic]));
                }
                $boost->update(['category_ids' => $ids ?: [$pgvt]]);
            }
        });

        (new \Database\Seeders\CitySeeder)->run(); // city pages for the new mosaic collection
        Cache::forget('campaigns:active');
    }

    public function down(): void
    {
        // Content change only.
    }
};
