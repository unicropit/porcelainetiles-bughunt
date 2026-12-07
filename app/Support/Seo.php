<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * SEO standard (requirements 20): page titles with the brand at the end, title / description
 * templates per page type (Settings → SEO) and the site-wide structured data.
 */
class Seo
{
    public const TEMPLATES = [
        'product' => ['title' => '{name} – {category}', 'description' => '{name}: {summary}'],
        'category' => ['title' => '{name} Manufacturer & Supplier', 'description' => '{blurb} Browse {count} designs and get factory prices from {brand}.'],
        'blog' => ['title' => '{title}', 'description' => '{summary}'],
        'page' => ['title' => '{title}', 'description' => '{summary}'],
        'city' => ['title' => '{keyword} Supplier in {city}', 'description' => 'Buy {keyword} in {city}, {state} direct from the Morbi factory. Sizes, finishes, delivery in {delivery} and factory prices from {brand}.'],
    ];

    /** "Page title | Brand" — once, and without cutting the page title short. */
    public static function title(string $title): string
    {
        $settings = app(Settings::class);
        $brand = (string) $settings->get('site_name');
        $title = trim(preg_replace('/\s+/', ' ', $title));

        if ($title === '') {
            return (string) ($settings->get('meta_title') ?: $brand);
        }
        if ($brand === '' || $settings->get('seo_brand_suffix', '1') !== '1' || Str::contains(Str::lower($title), Str::lower($brand))) {
            return $title;
        }

        return $title.' '.trim((string) $settings->get('seo_separator', '|')).' '.$brand;
    }

    /**
     * Fills a template for a page type. Empty placeholders are removed with their separators.
     *
     * @param  array<string, string|int|null>  $vars
     */
    public static function template(string $type, string $part, array $vars): string
    {
        $settings = app(Settings::class);
        $template = (string) ($settings->get("seo_tpl_{$type}_{$part}") ?: (self::TEMPLATES[$type][$part] ?? '{title}'));
        $vars += ['brand' => $settings->get('site_name')];

        $out = preg_replace_callback('/\{(\w+)\}/', fn ($m) => trim((string) ($vars[$m[1]] ?? '')), $template);
        $out = preg_replace(['/\s+([,.:;!?])/', '/([–|:,-]\s*){2,}/u', '/^\s*[–|:,-]\s*|\s*[–|:,-]\s*$/u', '/\s+/'], ['$1', '$1 ', '', ' '], $out);

        return trim($part === 'description' ? Str::limit($out, 158, '…') : $out);
    }

    /** Organization + WebSite (with site search) — on every page. */
    public static function siteGraph(): array
    {
        $settings = app(Settings::class);
        $org = array_filter([
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $settings->get('site_name'),
            'url' => url('/'),
            'logo' => $settings->assetUrl('logo'),
            'email' => $settings->get('email_sales'),
            'telephone' => $settings->get('phone_primary'),
            'address' => $settings->get('address') ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->get('address'), 'addressCountry' => 'IN'] : null,
            'sameAs' => array_values($settings->socialLinks()) ?: null,
        ]);

        return [
            $org,
            [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'url' => url('/'),
                'name' => $settings->get('site_name'),
                'publisher' => ['@id' => url('/').'#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('products.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];
    }

    /** LocalBusiness for the home, contact and city pages. */
    public static function localBusiness(array $extra = []): array
    {
        $settings = app(Settings::class);

        return array_filter([
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#business',
            'name' => $settings->get('site_name'),
            'url' => url('/'),
            'image' => $settings->assetUrl('og_default_image') ?? $settings->assetUrl('logo'),
            'telephone' => $settings->get('phone_primary'),
            'email' => $settings->get('email_sales'),
            'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $settings->get('address'), 'addressLocality' => 'Morbi', 'addressRegion' => 'Gujarat', 'addressCountry' => 'IN']),
            'openingHours' => $settings->get('business_hours'),
            'parentOrganization' => ['@id' => url('/').'#organization'],
        ] + $extra);
    }

    /** @param list<array{0: string, 1: ?string}> $crumbs [name, url] */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_map(fn ($c, $i) => array_filter(['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?? null]), $crumbs, array_keys($crumbs))),
        ];
    }

    public static function script(array $graph): string
    {
        $data = isset($graph['@type']) || isset($graph['@graph']) ? $graph : ['@graph' => array_values($graph)];

        return '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'</script>';
    }
}
