<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const SORTS = [
        'featured' => 'Featured',
        'name' => 'Name (A–Z)',
        'name_desc' => 'Name (Z–A)',
        'newest' => 'Newest',
    ];

    public function index(Request $request)
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, string $category)
    {
        $category = Category::active()->where('slug', $category)->firstOrFail();

        return $this->listing($request, $category);
    }

    /** /category/{slug} → /products/{slug} */
    public function legacyCategory(Request $request, string $slug)
    {
        $category = Category::active()->where('slug', $slug)->firstOrFail();

        return redirect($category->url().($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
    }

    /**
     * Header search autosuggest.
     */
    public function suggest(Request $request)
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $items = Product::visible()->search($term)->with('category:id,name')
            ->orderByRaw('CASE WHEN products.name LIKE ? OR products.brand_name LIKE ? THEN 0 ELSE 1 END', [$term.'%', $term.'%'])
            ->orderBy('products.name')
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'category' => trim(($p->brand_name ? $p->brand_name.' · ' : '').$p->category?->name),
                'url' => $p->url(),
                'image' => $p->imageUrl(),
            ]);

        return response()->json([
            'items' => $items,
            'all' => route('products.index', ['q' => $term]),
        ]);
    }

    /** Tile area in mm² from a label like "600 × 1200 mm", for sorting sizes small to large. */
    private static function area(string $label): int
    {
        preg_match_all('/\d+/', $label, $m);

        return isset($m[0][1]) ? (int) $m[0][0] * (int) $m[0][1] : PHP_INT_MAX;
    }

    /**
     * Shop order (requirements 18.1): admin-pinned and campaign products, then the most inquired,
     * then recommendations for this visitor, then the rest of the range.
     */
    private function recommendedOrder(Request $request, $query, ?Category $category): void
    {
        $campaign = rescue(fn () => \App\Support\CampaignResolver::current($request), null, report: false);
        $first = array_values(array_unique(array_merge(
            Product::visible()->whereNotNull('pin_position')->orderBy('pin_position')->pluck('id')->all(),
            $campaign?->recommendedIds() ?? [],
        )));
        $top = \App\Support\Recommendations::eligible()->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->where('inquiries_30d', '>', 0)->orderByDesc('inquiries_30d')->limit(4)->pluck('products.id')->all();
        $personal = rescue(fn () => \App\Support\Recommendations::forVisitor($request, 8, array_merge($first, $top))->pluck('id')->all(), [], report: false);

        $ranked = array_values(array_unique(array_merge($first, $top, $personal)));
        if ($ranked) {
            $cases = collect($ranked)->map(fn ($id, $pos) => 'WHEN products.id = '.(int) $id.' THEN '.$pos)->implode(' ');
            $query->orderByRaw("CASE {$cases} ELSE ".count($ranked).' END');
        }
        $query->orderByDesc('products.rec_score')->orderByDesc('products.is_featured')->orderBy('products.sort')->orderBy('products.name');
    }

    private function listing(Request $request, ?Category $category)
    {
        $term = trim((string) $request->query('q'));
        $forms = array_values(array_intersect((array) $request->query('form', []), array_keys(config('unicrop.product_forms'))));
        $crops = array_values(array_filter(array_map(fn ($c) => mb_substr(trim((string) $c), 0, 60), (array) $request->query('crop', []))));
        $sizes = array_values(array_filter(array_map(fn ($s) => mb_substr(trim((string) $s), 0, 60), (array) $request->query('size', []))));
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'featured';

        $query = Product::visible()
            ->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($forms, fn ($q) => $q->whereIn('form', $forms))
            ->when($sizes, fn ($q) => $q->whereHas('variants', fn ($v) => $v->whereIn('label', $sizes)))
            ->when($crops, fn ($q) => $q->where(function ($w) use ($crops) {
                foreach ($crops as $crop) {
                    $w->orWhere('crops', 'like', '%'.$crop.'%');
                }
            }))
            ->search($term);

        // Products without an image never take top positions (requirements 18.4).
        $query->orderByRaw("CASE WHEN products.image IS NULL OR products.image = '' THEN 1 ELSE 0 END");

        match ($sort) {
            'name' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'newest' => $query->orderByDesc('id'),
            default => $this->recommendedOrder($request, $query, $category),
        };

        $products = $query->paginate(config('unicrop.products_per_page'))->withQueryString();

        // Form facet counts for the current category / search (ignoring the form filter itself).
        $formCounts = Product::visible()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->search($term)
            ->whereNotNull('form')
            ->selectRaw('form, count(*) as total')
            ->groupBy('form')
            ->pluck('total', 'form');

        // Size facet from the product variants (tile sizes).
        $sizeCounts = \App\Models\ProductVariant::query()
            ->whereIn('product_id', Product::visible()->when($category, fn ($q) => $q->where('category_id', $category->id))->select('products.id'))
            ->selectRaw('label, count(distinct product_id) as total')
            ->groupBy('label')
            ->pluck('total', 'label')
            ->sortKeysUsing(fn ($a, $b) => self::area($a) <=> self::area($b) ?: strnatcmp($a, $b));

        // Application facet from the comma-separated "recommended for" field.
        $cropCounts = Product::visible()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->whereNotNull('crops')->where('crops', '!=', '')
            ->pluck('crops')
            ->flatMap(fn ($c) => array_unique(array_filter(array_map(fn ($x) => ucfirst(trim($x)), explode(',', $c)))))
            ->countBy()
            ->sortDesc()
            ->take(20);

        return view('site.catalog', [
            'current' => $category,
            'crops' => $crops,
            'sizes' => $sizes,
            'sizeCounts' => $sizeCounts,
            'cropCounts' => $cropCounts,
            'products' => $products,
            'term' => $term,
            'forms' => $forms,
            'formCounts' => $formCounts,
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }
}
