<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\CityTemplate;
use App\Models\Product;
use App\Support\CityPages;
use Illuminate\Http\Request;

/** Multi-city pages (requirements 22). */
class CityController extends Controller
{
    public static function resolve(string $slug): ?array
    {
        return rescue(fn () => CityPages::resolve($slug), null, report: false);
    }

    /** Called by the root-address route for /{collection}-supplier-in-{city} and /{collection}-suppliers. */
    public function show(Request $request, array $resolved)
    {
        $template = $resolved['template'];

        if ($resolved['type'] === 'hub') {
            return view('site.city.hub', [
                'template' => $template,
                'cities' => City::active()->get()->groupBy(fn ($c) => $c->state ?: 'Other'),
            ]);
        }

        $city = $resolved['city'];
        $vars = CityPages::vars($template, $city);

        return view('site.city.show', [
            'template' => $template,
            'city' => $city,
            'vars' => $vars,
            'intro' => CityPages::fill($city->intro ?: CityPages::variant((array) $template->intros, $city), $vars),
            'body' => CityPages::fill(CityPages::variant((array) $template->bodies, $city, 1), $vars),
            'faqs' => CityPages::faqs($template, $city),
            'products' => Product::visible()->where('category_id', $template->category_id)->whereNotNull('image')
                ->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
                ->orderByRaw('CASE WHEN pin_position IS NULL THEN 1 ELSE 0 END')->orderBy('pin_position')
                ->orderByDesc('inquiries_30d')->orderByDesc('is_featured')->orderBy('sort')->limit(8)->get(),
            'nearby' => $city->nearbyCities(),
            'others' => CityTemplate::where('is_active', true)->whereKeyNot($template->id)->whereHas('category', fn ($q) => $q->where('is_active', true))->orderBy('keyword')->get(),
        ]);
    }

    /** /cities — every city we have pages for. */
    public function index()
    {
        return view('site.city.index', [
            'cities' => City::active()->get()->groupBy(fn ($c) => $c->state ?: 'Other')->sortKeys(),
            'templates' => CityTemplate::where('is_active', true)->whereHas('category', fn ($q) => $q->where('is_active', true))->orderBy('keyword')->get(),
        ]);
    }

    /** /cities/{city} — all tile collections supplied in one city. */
    public function city(string $slug)
    {
        $city = City::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('site.city.city', [
            'city' => $city,
            'templates' => CityTemplate::where('is_active', true)->with('category')->whereHas('category', fn ($q) => $q->where('is_active', true))->orderBy('keyword')->get(),
            'nearby' => $city->nearbyCities(),
        ]);
    }

    /** City sitemap, split into files of 50,000 addresses. */
    public function sitemap(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));
        $urls = CityPages::allUrls()->forPage($page, 50000)->values();
        abort_if($urls->isEmpty() && $page > 1, 404);

        return response()->view('site.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
