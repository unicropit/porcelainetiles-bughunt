<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\ProductSections;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('category:id,name')
            ->withCount(['variants', 'images'])
            ->search($request->query('q'))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'hidden', fn ($q) => $q->where('is_active', false))
            ->when($request->query('status') === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($request->query('status') === 'no-image', fn ($q) => $q->whereNull('image'))
            ->when($request->query('status') === 'incomplete', fn ($q) => $q->incomplete())
            ->when($request->query('status') === 'pinned', fn ($q) => $q->whereNotNull('pin_position')->reorder('pin_position'))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'incompleteCount' => Product::incomplete()->count(),
            'categoryOptions' => Category::ordered()->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'category_id' => $request->integer('category') ?: null]),
            'categoryOptions' => Category::ordered()->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        $seo = \App\Support\SeoFields::validate($request);
        $product = DB::transaction(function () use ($request, $seo) {
            $product = Product::create($this->validated($request));
            $this->syncRelations($request, $product);
            \App\Support\SeoFields::apply($seo, $request, $product, 'share');

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('status', "Product “{$product->name}” created.");
    }

    public function edit(Product $product)
    {
        $product->load(['variants', 'images', 'documents']);

        return view('admin.products.form', [
            'product' => $product,
            'categoryOptions' => Category::ordered()->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $seo = \App\Support\SeoFields::validate($request);
        DB::transaction(function () use ($request, $product, $seo) {
            $product->update($this->validated($request, $product));
            $this->syncRelations($request, $product);
            \App\Support\SeoFields::apply($seo, $request, $product, 'share');
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product saved.');
    }

    public function destroy(Product $product)
    {
        $product->load(['images', 'documents']);

        Uploads::delete($product->image);
        $product->images->each(fn ($image) => Uploads::delete($image->path));
        $product->documents->each(fn ($doc) => Uploads::delete($doc->path));
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "Product “{$product->name}” deleted.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => 'required|string|max:190',
            'brand_name' => 'nullable|string|max:120',
            'slug' => ['required', 'string', 'max:190', Rule::unique('products', 'slug')->ignore($product)],
            'category_id' => 'required|exists:categories,id',
            'sku' => 'nullable|string|max:100',
            'form' => ['nullable', Rule::in(array_keys(config('unicrop.product_forms')))],
            'short_description' => 'nullable|string|max:600',
            'description' => 'nullable|string|max:100000',
            'composition' => 'nullable|string|max:20000',
            'dosage' => 'nullable|string|max:20000',

            'sections' => 'nullable|array',
            'sections.*' => 'nullable|string|max:2000',
            'section_images' => 'nullable|array',
            'section_images.*' => 'image|mimes:png,jpg,jpeg,webp|max:4096',
            'remove_section_images' => 'nullable|array',
            'crops' => 'nullable|string|max:255',
            'moq' => 'nullable|string|max:100',
            'price_note' => 'nullable|string|max:100',
            'sort' => 'nullable|integer|min:0|max:100000',
            'pin_position' => 'nullable|integer|min:1|max:100',
            'video_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(www\.)?(youtube\.com|youtu\.be|vimeo\.com|player\.vimeo\.com)\/|\.mp4$/i'],
            'meta_title' => 'nullable|string|max:190',
            'meta_description' => 'nullable|string|max:300',

            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:3072',
            'gallery' => 'nullable|array|max:10',
            'gallery.*' => 'image|mimes:png,jpg,jpeg,webp|max:3072',
            'remove_images' => 'nullable|array',
            'remove_images.*' => 'integer',

            'faqs' => 'nullable|array|max:20',
            'faqs.*.q' => 'nullable|string|max:255',
            'faqs.*.a' => 'nullable|string|max:2000',

            'variants' => 'nullable|array|max:30',
            'variants.*.label' => 'nullable|string|max:60',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.moq' => 'nullable|string|max:100',

            'documents' => 'nullable|array|max:10',
            'documents.*.title' => 'nullable|string|max:190',
            'documents.*.type' => ['nullable', Rule::in(array_keys(config('unicrop.document_types')))],
            'documents.*.file' => 'nullable|file|mimes:pdf|max:10240',
            'remove_documents' => 'nullable|array',
            'remove_documents.*' => 'integer',
        ], [], [
            'category_id' => 'category',
            'gallery.*' => 'gallery image',
            'documents.*.file' => 'document file',
        ]);

        return [
            ...collect($data)->only([
                'name', 'brand_name', 'slug', 'category_id', 'sku', 'form', 'short_description', 'description', 'composition',
                'dosage', 'crops', 'moq', 'price_note', 'meta_title', 'meta_description',
            ])->all(),
            'faqs' => array_values(array_filter(array_map(
                fn ($f) => ['q' => trim((string) ($f['q'] ?? '')), 'a' => trim((string) ($f['a'] ?? ''))],
                (array) ($data['faqs'] ?? []),
            ), fn ($f) => $f['q'] !== '' && $f['a'] !== '')) ?: null,
            ...($request->has('sections_form') ? ['sections' => $this->sections($request, $product)] : []),
            'sort' => (int) ($data['sort'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'pin_position' => $data['pin_position'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'exclude_from_recommendations' => $request->boolean('exclude_from_recommendations'),
        ];
    }

    /** Text of the long page sections; pictures are kept unless removed (uploads are handled after saving). */
    private function sections(Request $request, ?Product $product): ?array
    {
        $old = (array) ($product?->sections ?? []);
        $values = ProductSections::clean((array) $request->input('sections', []));
        foreach (ProductSections::fields() as $key => $field) {
            if ($field['type'] === 'image' && ! empty($old[$key]) && ! in_array($key, (array) $request->input('remove_section_images', []), true)) {
                $values[$key] = $old[$key];
            } elseif ($field['type'] === 'image' && ! empty($old[$key]) && str_starts_with((string) $old[$key], 'uploads/') && ! str_starts_with((string) $old[$key], 'uploads/legacy/')) {
                Uploads::delete($old[$key]);
            }
        }

        return $values ?: null;
    }

    private function syncRelations(Request $request, Product $product): void
    {
        // Long page section pictures
        $sections = (array) $product->sections;
        foreach ((array) $request->file('section_images', []) as $key => $file) {
            if (($fields = ProductSections::fields()) && ($fields[$key]['type'] ?? null) === 'image') {
                if (! empty($sections[$key]) && str_starts_with((string) $sections[$key], 'uploads/') && ! str_starts_with((string) $sections[$key], 'uploads/legacy/')) {
                    Uploads::delete($sections[$key]);
                }
                $sections[$key] = Uploads::store($file, 'products', $product->slug.'-'.$key);
            }
        }
        if ($sections !== (array) $product->sections) {
            $product->update(['sections' => $sections ?: null]);
        }

        // Main image
        if ($request->boolean('remove_image')) {
            Uploads::delete($product->image);
            $product->update(['image' => null]);
        }
        if ($request->hasFile('image')) {
            Uploads::delete($product->image);
            $product->update(['image' => Uploads::store($request->file('image'), 'products', $product->slug)]);
        }

        // Gallery
        $product->images()->whereIn('id', (array) $request->input('remove_images', []))->get()
            ->each(function ($image) {
                Uploads::delete($image->path);
                $image->delete();
            });
        $sort = (int) $product->images()->max('sort');
        foreach ((array) $request->file('gallery', []) as $file) {
            $product->images()->create(['path' => Uploads::store($file, 'products', $product->slug), 'sort' => ++$sort]);
        }

        // Pack sizes: the form always posts the full list
        $product->variants()->delete();
        foreach (array_values((array) $request->input('variants', [])) as $i => $row) {
            if (filled($row['label'] ?? null)) {
                $product->variants()->create([
                    'label' => trim($row['label']),
                    'sku' => $row['sku'] ?? null,
                    'moq' => $row['moq'] ?? null,
                    'sort' => $i,
                ]);
            }
        }

        // Documents
        $product->documents()->whereIn('id', (array) $request->input('remove_documents', []))->get()
            ->each(function ($doc) {
                Uploads::delete($doc->path);
                $doc->delete();
            });
        foreach ((array) $request->input('documents', []) as $key => $row) {
            $file = $request->file("documents.{$key}.file");
            if ($file) {
                $product->documents()->create([
                    'title' => filled($row['title'] ?? null) ? $row['title'] : $product->name.' — '.config('unicrop.document_types.'.($row['type'] ?? 'other')),
                    'type' => $row['type'] ?? 'other',
                    'path' => Uploads::store($file, 'documents', $product->slug),
                ]);
            }
        }
    }
}
