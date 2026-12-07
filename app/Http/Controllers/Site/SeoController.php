<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SecurityHeaders;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('products.index'), 'priority' => '0.9'],
            ['loc' => route('contact'), 'priority' => '0.7'],
        ]);

        Category::active()->ordered()->where('noindex', false)->get(['slug', 'updated_at'])->each(function (Category $category) use ($urls) {
            $urls->push(['loc' => $category->url(), 'priority' => '0.8', 'lastmod' => $category->updated_at?->toAtomString()]);
        });

        // Products with their pictures (image sitemap, requirements 20.4); noindexed ones left out.
        Product::visible()->where('noindex', false)->with(['category:id,slug', 'images'])->orderBy('id')->get()->each(function (Product $product) use ($urls) {
            $urls->push(['loc' => $product->url(), 'priority' => '0.7', 'lastmod' => $product->updated_at?->toAtomString(),
                'images' => array_slice(array_filter($product->gallery(), fn ($i) => ! str_ends_with($i['url'], '.svg')), 0, 10)]);
        });

        Page::published()->where('noindex', false)->get(['slug', 'updated_at'])->each(function (Page $page) use ($urls) {
            $urls->push([
                'loc' => route('page', $page->slug),
                'priority' => $page->slug === 'about' ? '0.6' : '0.3',
                'lastmod' => $page->updated_at?->toAtomString(),
            ]);
        });

        $urls->push(['loc' => route('blog.index'), 'priority' => '0.6']);
        rescue(fn () => BlogPost::published()->where('noindex', false)->orderBy('id')->get(['slug', 'updated_at'])->each(function (BlogPost $post) use ($urls) {
            $urls->push(['loc' => $post->url(), 'priority' => '0.5', 'lastmod' => $post->updated_at?->toAtomString()]);
        }), null, report: false);

        return response()
            ->view('site.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots(\App\Support\Settings $settings)
    {
        // Until go-live (Settings → SEO), keep this copy of the site out of search results.
        if (! SecurityHeaders::indexingAllowed()) {
            return response("User-agent: *\nDisallow: /\n")->header('Content-Type', 'text/plain; charset=utf-8');
        }

        // The admin address is private, so it is never listed here (it sends noindex headers instead).
        $private = ['Disallow: /install', 'Disallow: /l/', 'Disallow: /quote/', 'Disallow: /account', 'Disallow: /login', 'Disallow: /inquiry/', 'Disallow: /thank-you', 'Disallow: /*?*sort=', 'Disallow: /*?*form%5B', 'Disallow: /*?*size%5B'];
        $lines = ['User-agent: *', ...$private, ''];

        foreach (self::AI_BOTS as $setting => $bots) {
            $allowed = $settings->get($setting, $setting === 'ai_ccbot' ? '0' : '1') === '1';
            foreach ($bots as $bot) {
                $lines[] = 'User-agent: '.$bot;
            }
            array_push($lines, ...($allowed ? $private : ['Disallow: /']));
            $lines[] = '';
        }

        if ($extra = trim((string) $settings->get('robots_extra'))) {
            $lines[] = $extra;
            $lines[] = '';
        }
        $lines[] = 'Sitemap: '.route('sitemap');
        if (rescue(fn () => \App\Models\City::where('is_active', true)->exists(), false, report: false)) {
            $lines[] = 'Sitemap: '.route('sitemap.cities');
        }
        $lines[] = '';

        return response(implode("\n", $lines))->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public const AI_BOTS = [
        'ai_gptbot' => ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User'],
        'ai_claudebot' => ['ClaudeBot', 'Claude-User', 'Claude-SearchBot'],
        'ai_perplexity' => ['PerplexityBot', 'Perplexity-User'],
        'ai_google_extended' => ['Google-Extended'],
        'ai_ccbot' => ['CCBot'],
    ];

    /** llms.txt (llmstxt.org): a plain summary of the business and its key pages for AI assistants. */
    public function llms(\App\Support\Settings $settings)
    {
        $site = (string) $settings->get('site_name');
        $out = ['# '.$site, '', '> '.trim(preg_replace('/\s+/', ' ', (string) $settings->get('llms_intro'))), ''];

        $out[] = '## Tile collections';
        foreach (Category::active()->ordered()->where('noindex', false)->get() as $c) {
            $out[] = '- ['.$c->name.']('.$c->url().')'.($c->blurb ? ': '.$c->blurb : '');
        }
        $out[] = '';
        $out[] = '## Buying guides';
        rescue(fn () => BlogPost::published()->where('noindex', false)->latest('published_at')->limit(20)->get()->each(function ($p) use (&$out) {
            $out[] = '- ['.$p->title.']('.$p->url().'): '.$p->summary(140);
        }), null, report: false);
        $out[] = '';
        $out[] = '## Contact';
        $out[] = '- [Send an inquiry or ask for factory prices]('.route('contact').')';
        $out[] = '- [Request a callback]('.route('callback.page').')';
        if ($about = Page::published()->where('slug', 'about')->first()) {
            $out[] = '- [About '.$site.']('.route('page', 'about').')';
        }
        $out[] = '';

        return response(implode("\n", $out))->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('X-Robots-Tag', SecurityHeaders::indexingAllowed() ? 'noindex' : 'noindex, nofollow');
    }

    /** Web app manifest with the generated favicon sizes (Android home screen, requirements 9.2). */
    public function manifest(\App\Support\Settings $settings)
    {
        $dir = \App\Support\FaviconGenerator::DIR;
        $icons = \App\Support\FaviconGenerator::exists()
            ? [['src' => asset($dir.'/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => asset($dir.'/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable']]
            : [['src' => asset('favicon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml']];

        return response()->json([
            'name' => $settings->get('site_name'),
            'short_name' => \Illuminate\Support\Str::limit((string) $settings->get('site_name'), 12, ''),
            'start_url' => '/',
            'display' => 'browser',
            'background_color' => '#ffffff',
            'theme_color' => '#111111',
            'icons' => $icons,
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES);
    }
}
