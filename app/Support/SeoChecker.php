<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * SEO checker (requirements 20.3): missing or duplicate titles and descriptions, lengths, alt text,
 * thin content, focus keyword use, hidden pages — plus the broken-link report.
 */
class SeoChecker
{
    public const THIN = ['product' => 80, 'category' => 60, 'page' => 250, 'post' => 900];

    /** @return Collection<int, array{type: string, label: string, edit: string, view: string, title: string, issues: list<array{level: string, text: string}>}> */
    public static function scan(): Collection
    {
        $items = collect();

        foreach (Product::with(['category:id,name,slug', 'variants:id,product_id,label', 'images'])->where('is_active', true)->get() as $p) {
            $title = Seo::title($p->meta_title ?: Seo::template('product', 'title', ['name' => $p->name, 'category' => $p->category?->name, 'size' => $p->variants->first()?->label, 'finish' => $p->formLabel()]));
            $items->push(self::item('product', $p->name, route('admin.products.edit', $p), $p->url(), $title, $p->meta_description, $p->focus_keyword,
                strip_tags($p->short_description.' '.$p->description), $p->noindex, [
                    ! $p->image ? ['error', 'No main image (it goes to the end of the shop and is never recommended).'] : null,
                    $p->images->contains(fn ($i) => blank($i->alt)) ? ['warn', 'Gallery image without alt text.'] : null,
                    ! $p->faqList() ? ['info', 'No FAQs (they help Google and AI answers).'] : null,
                ]));
        }
        foreach (Category::withCount('products')->where('is_active', true)->get() as $c) {
            $title = Seo::title($c->meta_title ?: Seo::template('category', 'title', ['name' => $c->name, 'count' => $c->products_count]));
            $items->push(self::item('category', $c->name, route('admin.categories.edit', $c), $c->url(), $title, $c->meta_description, $c->focus_keyword,
                strip_tags($c->intro.' '.$c->blurb.' '.$c->description), $c->noindex, [! $c->intro ? ['info', 'No intro sentence under the heading.'] : null]));
        }
        foreach (Page::where('is_published', true)->get() as $pg) {
            $items->push(self::item('page', $pg->title, route('admin.pages.edit', $pg), $pg->url(), Seo::title($pg->meta_title ?: $pg->title), $pg->meta_description, $pg->focus_keyword, strip_tags((string) $pg->body), $pg->noindex, []));
        }
        foreach (BlogPost::where('is_published', true)->get() as $post) {
            $items->push(self::item('post', $post->title, route('admin.blog.edit', $post), $post->url(), Seo::title($post->meta_title ?: $post->title), $post->meta_description, $post->focus_keyword,
                strip_tags((string) $post->body), $post->noindex, [
                    ! $post->image ? ['warn', 'No featured image (1200 × 630 recommended).'] : null,
                    preg_match('/<img(?![^>]*\balt="[^"]+")[^>]*>/i', (string) $post->body) ? ['warn', 'Image in the text without alt text.'] : null,
                    preg_match('/<h1[\s>]/i', (string) $post->body) ? ['warn', 'Uses an H1 inside the text (the page already has one).'] : null,
                ]));
        }

        // Duplicate titles across the whole site.
        $dupes = $items->groupBy(fn ($i) => Str::lower($i['title']))->filter(fn ($g) => $g->count() > 1);
        $items = $items->map(function ($i) use ($dupes) {
            if ($dupes->has(Str::lower($i['title']))) {
                $i['issues'][] = ['level' => 'error', 'text' => 'Same title as '.($dupes[Str::lower($i['title'])]->count() - 1).' other page(s).'];
            }

            return $i;
        });

        return $items->sortByDesc(fn ($i) => collect($i['issues'])->sum(fn ($x) => ['error' => 100, 'warn' => 10, 'info' => 1][$x['level']]))->values();
    }

    private static function item(string $type, string $label, string $edit, string $view, string $title, ?string $description, ?string $keyword, string $text, $noindex, array $extra): array
    {
        $issues = [];
        $add = function ($level, $text) use (&$issues) { $issues[] = ['level' => $level, 'text' => $text]; };
        $words = str_word_count(html_entity_decode($text));

        $len = mb_strlen($title);
        if ($len > 65) {
            $add('warn', "Title is {$len} characters; Google shows about 60.");
        }
        $d = mb_strlen((string) $description);
        if ($d === 0) {
            $add($type === 'product' || $type === 'category' ? 'info' : 'warn', 'No SEO description of its own'.($type === 'product' || $type === 'category' ? ' (the template is used).' : '.'));
        } elseif ($d < 70 || $d > 160) {
            $add('warn', "Description is {$d} characters; aim for 140–155.");
        }
        if ($words < (self::THIN[$type] ?? 100)) {
            $add('warn', "Thin content: {$words} words (aim for at least ".self::THIN[$type].').');
        }
        if ($keyword) {
            $k = Str::lower($keyword);
            if (! Str::contains(Str::lower($title), $k)) {
                $add('info', 'Focus keyword is not in the title.');
            }
            if (! Str::contains(Str::lower(Str::limit($text, 600, '')), $k)) {
                $add('info', 'Focus keyword is not in the first paragraph.');
            }
        } else {
            $add('info', 'No focus keyword set.');
        }
        if ($noindex) {
            $add('info', 'Hidden from search engines (noindex).');
        }
        foreach (array_filter($extra) as [$level, $text]) {
            $add($level, $text);
        }

        return ['type' => $type, 'label' => $label, 'edit' => $edit, 'view' => $view, 'title' => $title, 'issues' => $issues];
    }

    /* ---------- Broken links ---------- */

    /** Checks every link in the written content. Internal links against the site's routes; external ones with a HEAD request. */
    public static function scanLinks(int $maxExternal = 60): int
    {
        $sources = collect();
        Product::where('is_active', true)->get(['id', 'name', 'description', 'composition', 'dosage'])->each(fn ($p) => $sources->push(['product', $p->id, $p->name, $p->description.$p->composition.$p->dosage]));
        Category::get(['id', 'name', 'description'])->each(fn ($c) => $sources->push(['category', $c->id, $c->name, $c->description]));
        Page::get(['id', 'title', 'body'])->each(fn ($p) => $sources->push(['page', $p->id, $p->title, $p->body]));
        BlogPost::get(['id', 'title', 'body'])->each(fn ($p) => $sources->push(['post', $p->id, $p->title, $p->body]));

        $host = parse_url(url('/'), PHP_URL_HOST);
        $checked = [];
        $broken = [];
        $external = 0;

        foreach ($sources as [$type, $id, $label, $html]) {
            preg_match_all('/<a\s[^>]*href="([^"#]+)/i', (string) $html, $m);
            foreach (array_unique($m[1]) as $href) {
                $href = html_entity_decode(trim($href));
                if ($href === '' || preg_match('#^(mailto:|tel:|javascript:|whatsapp:)#i', $href)) {
                    continue;
                }
                $isInternal = str_starts_with($href, '/') && ! str_starts_with($href, '//') || parse_url($href, PHP_URL_HOST) === $host;
                if (! $isInternal && $external >= $maxExternal && ! isset($checked[$href])) {
                    continue;
                }
                if (! isset($checked[$href])) {
                    $checked[$href] = $isInternal ? self::internalStatus($href) : self::externalStatus($href);
                    $external += $isInternal ? 0 : 1;
                }
                if ($checked[$href] === 0 || $checked[$href] >= 400) {
                    $broken[] = ['source_type' => $type, 'source_id' => $id, 'source_label' => Str::limit((string) $label, 185, ''), 'url' => Str::limit($href, 495, ''), 'status' => $checked[$href] ?: null, 'checked_at' => now()];
                }
            }
        }

        DB::table('broken_links')->delete();
        foreach (array_chunk($broken, 200) as $chunk) {
            DB::table('broken_links')->insert($chunk);
        }

        return count($broken);
    }

    public static function internalStatus(string $href): int
    {
        $path = '/'.ltrim((string) parse_url($href, PHP_URL_PATH), '/');
        try {
            $request = \Illuminate\Http\Request::create($path);
            $route = Route::getRoutes()->match($request);
            // Catch-all and model routes: check the record really exists.
            $params = $route->parameters();
            $exists = match ($route->getName()) {
                'blog.show' => BlogPost::published()->where('slug', $params['slug'] ?? '')->exists(),
                'products.category' => Category::active()->where('slug', $params['category'] ?? '')->exists(),
                'products.show' => Product::visible()->where('slug', $params['product'] ?? '')->exists(),
                'page' => Page::published()->where('slug', $params['slug'] ?? '')->exists() || BlogPost::published()->where('slug', $params['slug'] ?? '')->exists(),
                default => true,
            };
            if ($exists) {
                return 200;
            }
        } catch (Throwable) {
            // no route → check the redirects
        }

        return \App\Models\Redirect::where('from_path', \App\Models\Redirect::normalize($path))->exists() ? 301 : 404;
    }

    public static function externalStatus(string $url): int
    {
        if (! preg_match('#^https?://#i', $url)) {
            return 0;
        }
        try {
            $response = Http::timeout(6)->withHeaders(['User-Agent' => 'Mozilla/5.0 (link checker)'])->head($url);
            if ($response->status() === 405 || $response->status() === 403) {
                $response = Http::timeout(6)->withHeaders(['User-Agent' => 'Mozilla/5.0 (link checker)'])->get($url);
            }

            return $response->status();
        } catch (Throwable) {
            return 0;
        }
    }
}
