<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Mcp\Files;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Tool;
use App\Mcp\ToolGroup;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductSections;

/** Catalogue: tile collections (categories) and products with sizes, photos, documents, long page sections and SEO. */
class CatalogTools extends ToolGroup
{
    private const PRODUCT_FIELDS = ['name', 'brand_name', 'slug', 'category_id', 'sku', 'form', 'short_description', 'description', 'composition', 'dosage', 'crops', 'moq', 'price_note', 'sort', 'pin_position', 'video_url', 'meta_title', 'meta_description', 'faqs', 'variants', 'is_active', 'is_featured', 'exclude_from_recommendations', 'focus_keyword', 'canonical_url', 'noindex', 'remove_og_image', 'remove_image', 'remove_images', 'remove_documents'];

    private const CATEGORY_FIELDS = ['name', 'slug', 'icon', 'blurb', 'description', 'intro', 'sort', 'meta_title', 'meta_description', 'is_active', 'focus_keyword', 'canonical_url', 'noindex', 'remove_og_image', 'remove_image'];

    public static function tools(): array
    {
        return [
            Tool::read('get_catalogue_options', 'Allowed values for catalogue fields: tile finishes (form), document types, collection icons, the collections, and the long product page sections (keys, labels, text or image).', [], [], fn () => [
                'finishes' => config('unicrop.product_forms'),
                'document_types' => config('unicrop.document_types'),
                'category_icons' => config('unicrop.category_icons'),
                'categories' => Category::ordered()->get(['id', 'name', 'slug', 'is_active']),
                'product_sections' => collect(ProductSections::schema())->map(fn ($s) => ['label' => $s['label'], 'hint' => $s['hint'] ?? null, 'fields' => $s['fields']])->all(),
            ], [User::ROLE_ADMIN]),

            ...self::categories(),
            ...self::products(),
        ];
    }

    /** @return list<Tool> */
    private static function categories(): array
    {
        $fields = [
            'name' => Schema::string('Collection name', 120),
            'slug' => Schema::string('Address part (default from the name); changing it adds a 301 redirect', 150),
            'icon' => Schema::enum(config('unicrop.category_icons'), 'Menu icon'),
            'blurb' => Schema::string('One line under the name', 255),
            'intro' => Schema::string('Short intro on the collection page', 1000),
            'description' => Schema::string('Long description (HTML, H2/H3 sections)', 20000),
            'sort' => Schema::int('Order (lower first)', 0, 100000),
            'meta_title' => Schema::string('SEO title', 190),
            'meta_description' => Schema::string('SEO description', 300),
            'is_active' => Schema::bool('Shown on the website'),
            'image' => Schema::file('Collection image (PNG, JPG or WebP, max 2 MB).'),
            'remove_image' => Schema::bool('Remove the current image'),
            ...Schema::seo(),
        ];

        return [
            Tool::read('list_categories', 'Tile collections (categories) in menu order with product counts.', [], [], fn () => [
                'items' => Category::ordered()->withCount('products')->get()->map(fn ($c) => Present::model($c, ['url' => $c->url()], ['description']))->all(),
            ], [User::ROLE_ADMIN]),

            Tool::read('get_category', 'One collection with all fields, its image and its products.', [
                'category' => Schema::ref('Category id or slug'),
            ], ['category'], function (array $a) {
                $c = self::find(Category::class, $a['category'], ['slug']);

                return Present::model($c, [
                    'url' => $c->url(),
                    'image_url' => Present::asset($c->image),
                    'og_image_url' => Present::asset($c->og_image),
                    'products' => $c->products()->orderBy('name')->get(['id', 'name', 'slug', 'is_active']),
                ]);
            }, [User::ROLE_ADMIN]),

            new Tool('create_category', 'Add a tile collection.', $fields, ['name'], function (array $a, User $user) {
                $input = self::files(array_merge(['is_active' => true, 'icon' => 'layers', 'sort' => (int) Category::max('sort') + 10], $a), ['image', 'og_image']);
                $before = self::maxId(Category::class);
                $result = self::call($user, CategoryController::class, 'store', $input);
                $c = self::created(Category::class, $before);

                return self::done($result, ['category' => $c ? Present::model($c, ['url' => $c->url()], ['description']) : null]);
            }),

            new Tool('update_category', 'Edit a collection. Only the fields you send change.', ['category' => Schema::ref('Category id or slug'), ...$fields], ['category'], function (array $a, User $user) {
                $c = self::find(Category::class, $a['category'], ['slug']);
                $current = $c->only(['name', 'slug', 'icon', 'blurb', 'description', 'intro', 'sort', 'meta_title', 'meta_description', 'is_active', 'focus_keyword', 'canonical_url', 'noindex']);
                $input = self::files(self::merge($current, $a, [...self::CATEGORY_FIELDS, 'image', 'og_image']), ['image', 'og_image']);
                $result = self::call($user, CategoryController::class, 'update', $input, ['category' => $c]);
                $c->refresh();

                return self::done($result, ['category' => Present::model($c, ['url' => $c->url(), 'image_url' => Present::asset($c->image)], ['description'])]);
            }),

            new Tool('delete_category', 'Delete an empty collection (move or delete its products first; or hide it with is_active=false). Confirm with the user first.', [
                'category' => Schema::ref('Category id or slug'),
            ], ['category'], function (array $a, User $user) {
                $c = self::find(Category::class, $a['category'], ['slug']);

                return self::done(self::call($user, CategoryController::class, 'destroy', [], ['category' => $c]));
            }, destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function products(): array
    {
        $fields = [
            'name' => Schema::string('Design name', 190),
            'brand_name' => Schema::string('Brand / series name', 120),
            'slug' => Schema::string('Address part (default from the name); changing it adds a 301 redirect', 190),
            'category_id' => Schema::int('Collection id (see list_categories)'),
            'sku' => Schema::string('SKU / design code', 100),
            'form' => Schema::enum(array_keys(config('unicrop.product_forms')), 'Finish'),
            'short_description' => Schema::string('Short description under the name', 600),
            'description' => Schema::string('Description (HTML, H2/H3 sections)', 100000),
            'composition' => Schema::string('Technical data (HTML)', 20000),
            'dosage' => Schema::string('Laying & care (HTML)', 20000),
            'crops' => Schema::string('Applications, comma-separated (e.g. Living room, Commercial floor)', 255),
            'moq' => Schema::string('Minimum order', 100),
            'price_note' => Schema::string('Price text, e.g. ₹48 / sq ft (blank = default)', 100),
            'sort' => Schema::int('Order (lower first)', 0, 100000),
            'pin_position' => Schema::int('Pin to this position in listings (1–100); 0 = not pinned', 0, 100),
            'video_url' => Schema::string('YouTube or Vimeo link, or a direct .mp4', 500),
            'meta_title' => Schema::string('SEO title', 190),
            'meta_description' => Schema::string('SEO description', 300),
            'faqs' => Schema::faqs(),
            'variants' => Schema::list(Schema::object(['label' => Schema::string('Size, e.g. 600 × 1200 mm', 60), 'sku' => Schema::string('SKU', 100), 'moq' => Schema::string('Minimum order', 100)], '', ['label']), 'Sizes; the list you send replaces all sizes', 30),
            'is_active' => Schema::bool('Shown on the website'),
            'is_featured' => Schema::bool('Featured on the home page'),
            'exclude_from_recommendations' => Schema::bool('Never recommend this product'),
            'sections' => Schema::object([], 'Long product page sections: {key: text}. Keys from get_catalogue_options → product_sections; only the keys you send change.'),
            'section_images' => Schema::object([], 'Pictures for image-type section keys: {key: https link / data URI / base64}'),
            'remove_section_images' => Schema::list(['type' => 'string'], 'Image section keys to clear'),
            'image' => Schema::file('Main photo (PNG, JPG or WebP, max 3 MB).'),
            'remove_image' => Schema::bool('Remove the main photo'),
            'gallery' => Schema::list(['type' => 'string'], 'Photos to ADD to the gallery (each a https link, data: URI or base64)', 10),
            'remove_images' => Schema::ids('Gallery photo ids to remove (see get_product → images)'),
            'documents' => Schema::list(Schema::object(['title' => Schema::string('Title', 190), 'type' => Schema::enum(array_keys(config('unicrop.document_types')), 'Type'), 'file' => Schema::file('PDF (max 10 MB).')], '', ['file']), 'PDFs to ADD', 10),
            'remove_documents' => Schema::ids('Document ids to remove (see get_product → documents)'),
            ...Schema::seo(),
        ];

        return [
            Tool::read('list_products', 'Products (tile designs) by name, 30 per page.', [
                'q' => Schema::string('Search name, SKU or brand'),
                'category' => Schema::int('Collection id'),
                'status' => Schema::enum(['active', 'hidden', 'featured', 'no-image', 'incomplete', 'pinned'], 'Filter'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $status = $a['status'] ?? null;
                $page = Product::query()->with('category:id,name')->withCount(['variants', 'images'])
                    ->search($a['q'] ?? null)
                    ->when($a['category'] ?? null, fn ($q, $c) => $q->where('category_id', (int) $c))
                    ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                    ->when($status === 'hidden', fn ($q) => $q->where('is_active', false))
                    ->when($status === 'featured', fn ($q) => $q->where('is_featured', true))
                    ->when($status === 'no-image', fn ($q) => $q->whereNull('image'))
                    ->when($status === 'incomplete', fn ($q) => $q->incomplete())
                    ->when($status === 'pinned', fn ($q) => $q->whereNotNull('pin_position')->reorder('pin_position'))
                    ->orderBy('name')->paginate(30, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn (Product $p) => [
                    'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'sku' => $p->sku, 'category' => $p->category?->name,
                    'form' => $p->form, 'is_active' => $p->is_active, 'is_featured' => $p->is_featured, 'pin_position' => $p->pin_position,
                    'sizes' => $p->variants_count, 'gallery_photos' => $p->images_count, 'has_image' => (bool) $p->image, 'url' => $p->url(),
                ]) + ['incomplete_count' => Product::incomplete()->count()];
            }, [User::ROLE_ADMIN]),

            Tool::read('get_product', 'One product with every field: sizes, photos (with ids), documents, FAQs, long page sections, SEO and what is still missing.', [
                'product' => Schema::ref('Product id or slug'),
            ], ['product'], fn (array $a) => self::productDetail(self::find(Product::class, $a['product'], ['slug'])), [User::ROLE_ADMIN]),

            new Tool('create_product', 'Add a product (tile design). Photos, documents and section pictures can be links or base64.', $fields, ['name', 'category_id'], function (array $a, User $user) {
                $input = self::productInput(array_merge(['is_active' => true], $a), null);
                $before = self::maxId(Product::class);
                $result = self::call($user, ProductController::class, 'store', $input);

                return self::done($result, ['product' => ($p = self::created(Product::class, $before)) ? self::productDetail($p) : null]);
            }),

            new Tool('update_product', 'Edit a product. Only the fields you send change; variants and faqs, when sent, replace the whole list; gallery and documents add files.', ['product' => Schema::ref('Product id or slug'), ...$fields], ['product'], function (array $a, User $user) {
                $p = self::find(Product::class, $a['product'], ['slug'], ['variants']);
                $current = $p->only(['name', 'brand_name', 'slug', 'category_id', 'sku', 'form', 'short_description', 'description', 'composition', 'dosage', 'crops', 'moq', 'price_note', 'sort', 'pin_position', 'video_url', 'meta_title', 'meta_description', 'is_active', 'is_featured', 'exclude_from_recommendations', 'focus_keyword', 'canonical_url', 'noindex']);
                $current['faqs'] = (array) $p->faqs;
                $current['variants'] = $p->variants->map->only(['label', 'sku', 'moq'])->all();
                $input = self::productInput(array_merge($current, $a), $p);
                $result = self::call($user, ProductController::class, 'update', $input, ['product' => $p]);

                return self::done($result, ['product' => self::productDetail($p->fresh())]);
            }),

            new Tool('delete_product', 'Delete a product with its photos and documents. Old inquiries keep the product name. Prefer is_active=false. Confirm with the user first.', [
                'product' => Schema::ref('Product id or slug'),
            ], ['product'], function (array $a, User $user) {
                $p = self::find(Product::class, $a['product'], ['slug']);

                return self::done(self::call($user, ProductController::class, 'destroy', [], ['product' => $p]));
            }, destructive: true),
        ];
    }

    /** Tool arguments → the product form's fields and uploads. */
    private static function productInput(array $a, ?Product $product): array
    {
        $input = collect($a)->only([...self::PRODUCT_FIELDS, 'image', 'og_image'])->all();
        $input['pin_position'] = ($input['pin_position'] ?? null) ?: null;
        $input = self::files($input, ['image', 'og_image']);

        foreach ((array) ($a['gallery'] ?? []) as $i => $photo) {
            $input['gallery'][] = Files::upload((string) $photo, 'gallery-'.($i + 1));
        }
        foreach (array_values((array) ($a['documents'] ?? [])) as $i => $doc) {
            $input['documents'][$i] = ['title' => $doc['title'] ?? null, 'type' => $doc['type'] ?? 'other', 'file' => Files::upload((string) ($doc['file'] ?? ''), 'document-'.($i + 1))];
        }
        foreach ((array) ($a['section_images'] ?? []) as $key => $picture) {
            $input['section_images'][$key] = Files::upload((string) $picture, (string) $key);
        }
        // The section text is only saved when the form says it was shown; keep the keys not sent.
        if (isset($a['sections']) || isset($a['remove_section_images'])) {
            $input['sections_form'] = '1';
            $input['sections'] = array_merge((array) ($product?->sections ?? []), (array) ($a['sections'] ?? []));
            $input['remove_section_images'] = array_values((array) ($a['remove_section_images'] ?? []));
        }

        return $input;
    }

    private static function productDetail(Product $p): array
    {
        $p->load(['category:id,name,slug', 'variants', 'images', 'documents']);

        return Present::model($p, [
            'url' => $p->url(),
            'image_url' => $p->imageUrl(),
            'og_image_url' => Present::asset($p->og_image),
            'category' => $p->category,
            'variants' => $p->variants->map->only(['id', 'label', 'sku', 'moq']),
            'images' => $p->images->map(fn ($i) => ['id' => $i->id, 'url' => Present::asset($i->path), 'alt' => $i->alt]),
            'documents' => $p->documents->map(fn ($d) => ['id' => $d->id, 'title' => $d->title, 'type' => $d->type, 'url' => $d->url()]),
            'missing' => $p->missing(),
        ], ['rec_reasons', 'legacy_id', 'legacy_slug']);
    }
}
