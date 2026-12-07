<?php

namespace App\Support;

use App\Models\City;
use App\Models\CityTemplate;

/**
 * Generated city pages (requirements 22.3): /{collection}-supplier-in-{city} and the collection hub
 * /{collection}-suppliers. Unknown combinations are a real 404. Text variants are picked per city
 * (stable, so a page doesn't change between visits) so neighbouring cities don't read the same.
 */
class CityPages
{
    /** @return array{type: 'page', template: CityTemplate, city: City}|array{type: 'hub', template: CityTemplate}|null */
    public static function resolve(string $slug): ?array
    {
        if (preg_match('/^([a-z0-9-]+?)-supplier-in-([a-z0-9-]+)$/', $slug, $m)) {
            $template = CityTemplate::where('slug', $m[1])->where('is_active', true)->with('category')->first();
            $city = $template && $template->category?->is_active ? City::where('slug', $m[2])->where('is_active', true)->first() : null;

            return $city ? ['type' => 'page', 'template' => $template, 'city' => $city] : null;
        }
        if (preg_match('/^([a-z0-9-]+)-suppliers$/', $slug, $m)) {
            $template = CityTemplate::where('slug', $m[1])->where('is_active', true)->with('category')->first();

            return $template && $template->category?->is_active ? ['type' => 'hub', 'template' => $template] : null;
        }

        return null;
    }

    public static function vars(CityTemplate $template, City $city): array
    {
        return [
            'city' => $city->name,
            'state' => $city->state,
            'keyword' => $template->keyword,
            'category' => $template->category?->name,
            'delivery' => $city->delivery_time ?: '3–7 days',
            'brand' => app(Settings::class)->get('site_name'),
        ];
    }

    public static function fill(?string $text, array $vars): string
    {
        return trim((string) preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? $m[0]), (string) $text));
    }

    /** One of the variants, chosen by the city (the same city always gets the same text). */
    public static function variant(array $variants, City $city, int $salt = 0): ?string
    {
        $variants = array_values(array_filter($variants, fn ($v) => filled($v)));

        return $variants ? $variants[(crc32($city->slug) + $salt) % count($variants)] : null;
    }

    /** @return list<array{q: string, a: string}> */
    public static function faqs(CityTemplate $template, City $city): array
    {
        $vars = self::vars($template, $city);
        $faqs = array_map(fn ($f) => ['q' => self::fill($f['q'] ?? '', $vars), 'a' => self::fill($f['a'] ?? '', $vars)], (array) $template->faqs);

        return array_values(array_filter(array_merge($faqs, $city->faqList()), fn ($f) => $f['q'] !== '' && $f['a'] !== ''));
    }

    /** Every city page URL, for the city sitemap. */
    public static function allUrls(): \Illuminate\Support\Collection
    {
        $templates = CityTemplate::where('is_active', true)->whereHas('category', fn ($q) => $q->where('is_active', true)->where('noindex', false))->get();
        $cities = City::active()->where('noindex', false)->get();

        $urls = collect();
        foreach ($templates as $t) {
            $urls->push(['loc' => $t->hubUrl(), 'lastmod' => $t->updated_at?->toAtomString(), 'priority' => '0.6']);
            foreach ($cities as $c) {
                $urls->push(['loc' => $c->pageUrl($t), 'lastmod' => max($t->updated_at, $c->updated_at)?->toAtomString(), 'priority' => '0.5']);
            }
        }
        foreach ($cities as $c) {
            $urls->push(['loc' => $c->hubUrl(), 'lastmod' => $c->updated_at?->toAtomString(), 'priority' => '0.4']);
        }

        return $urls;
    }
}
