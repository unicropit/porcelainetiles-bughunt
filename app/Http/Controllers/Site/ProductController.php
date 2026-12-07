<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function show(string $category, string $product)
    {
        $slug = $product;
        $product = Product::visible()->where('slug', $slug)->with('category')->first();

        if (! $product) {
            // Old product slugs (legacy_slug) keep working.
            $moved = Product::visible()->where('legacy_slug', $slug)->first();
            abort_unless($moved, 404);

            return redirect($moved->url(), 301);
        }

        // One address per product: the collection in the URL must be its own.
        if ($product->category->slug !== $category) {
            return redirect($product->url(), 301);
        }

        $product->load(['category', 'variants', 'images', 'documents']);

        $related = Product::visible()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
            ->orderByDesc('is_featured')->orderBy('sort')
            ->limit(4)
            ->get();

        return view('site.product', ['product' => $product, 'related' => $related]);
    }

    /** /product/{slug} → /products/{collection}/{slug} */
    public function legacy(string $slug)
    {
        $product = Product::visible()->where(fn ($q) => $q->where('slug', $slug)->orWhere('legacy_slug', $slug))->with('category')->first();
        abort_unless($product, 404);

        return redirect($product->url(), 301);
    }
}
