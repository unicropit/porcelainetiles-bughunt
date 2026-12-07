<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\BlogSeeder;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Turns a site that was installed with the old agri-input catalogue into the
 * porcelain tile website: removes the old categories, products, blog posts,
 * redirects and texts, then imports the tile catalogue, pages and blog.
 *
 * Runs by itself on the first visit after the deploy (AutoUpdate). Leads,
 * customers, quotations and visitor history are kept (their product links
 * are cleared, the product names stay on the leads). Does nothing on a fresh
 * install, where the installer seeds the tile catalogue directly.
 */
return new class extends Migration
{
    /** Category slugs of the old agri-input catalogue. */
    private const OLD_CATEGORIES = [
        'biofertilizer-products', 'pgrs', 'flowering-stimulant', 'bio-stimulants', 'silicon', 'hydro-gel',
        'organic-pesticides', 'insecticides', 'fungicides', 'herbicide', 'fertilizers', 'organic-fertilizers',
        'aquaculture', 'technicals', 'bulk-products', 'gardenica',
    ];

    /** Settings whose saved value is reset to the new default when it still holds the old text. */
    private const OLD_DEFAULTS = [
        'site_name' => 'Unicrop Biochem',
        'tagline' => 'Agri & Bio Solutions',
        'announcement' => 'Bulk, dealer & distributor enquiries welcome — request a quote on any product.',
        'hero_eyebrow' => 'B2B agri-input store',
        'hero_title' => 'Shop-style browsing. Wholesale-grade supply.',
        'hero_subtitle' => null,
        'about_intro' => null,
        'whatsapp_message' => null,
        'consent_text' => 'We use cookies to remember the products you look at, so our team can help you faster when you enquire.',
        'link_message' => null,
        'quote_terms' => "1. Prices are ex-works and exclusive of freight unless stated.\n2. Payment: 100% advance, or as agreed in writing.\n3. Dispatch within 7 working days of order confirmation.\n4. GST as applicable at the time of invoicing.\n5. Subject to local jurisdiction.",
        'default_price_note' => 'Price on request',
        'whatsapp_product_message' => "Hello, I'm interested in {product}{pack}{qty}. Please share price and availability.\n{url}",
        'product_cta_title' => 'Ready to Transform Your Farming?',
        'product_cta_text' => null,
        'trust_badges' => null,
        'meta_title' => null,
        'meta_description' => null,
    ];

    public function up(): void
    {
        $oldCategories = Category::whereIn('slug', self::OLD_CATEGORIES)->pluck('id');

        if ($oldCategories->isEmpty() && ! Product::whereNotNull('legacy_id')->exists()) {
            return; // fresh install or already switched
        }

        DB::transaction(function () use ($oldCategories) {
            $products = Product::whereIn('category_id', $oldCategories)->orWhereNotNull('legacy_id')->pluck('id');
            foreach ($products->chunk(200) as $ids) {
                DB::table('product_variants')->whereIn('product_id', $ids)->delete();
                DB::table('product_images')->whereIn('product_id', $ids)->delete();
                DB::table('product_documents')->whereIn('product_id', $ids)->delete();
                foreach (['lead_items', 'quotation_items', 'tracked_links', 'events'] as $table) {
                    DB::table($table)->whereIn('product_id', $ids)->update(['product_id' => null]);
                }
                Product::whereIn('id', $ids)->delete();
            }

            DB::table('events')->whereIn('category_id', $oldCategories)->update(['category_id' => null]);
            Category::whereIn('id', $oldCategories)->whereDoesntHave('products')->delete();

            // Imported blog posts and their now-empty categories, and redirects to the old pages.
            BlogPost::whereNotNull('legacy_id')->delete();
            BlogCategory::whereDoesntHave('posts')->delete();
            DB::table('redirects')->delete();

            // Static pages get the tile text.
            foreach (PageSeeder::pages() as $slug => $page) {
                Page::updateOrCreate(['slug' => $slug], $page);
            }

            // Saved settings that still hold the old site's wording fall back to the new defaults.
            foreach (Setting::whereIn('key', array_keys(self::OLD_DEFAULTS))->get() as $setting) {
                $value = (string) $setting->value;
                if ($value === (string) self::OLD_DEFAULTS[$setting->key] || preg_match('/unicrop|farm|crop|agri|fertili|pesticide/i', $value)) {
                    $setting->delete();
                }
            }
        });

        (new CatalogSeeder)->run();
        (new BlogSeeder)->run();

        Cache::forget('site-settings');
    }

    public function down(): void
    {
        //
    }
};
