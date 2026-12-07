<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Product;
use App\Models\SeasonBoost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Recommendation engine (requirements 18.1–18.2) for this B2B site, where "sales" are inquiries.
 *
 * Daily (DailyJob): per product the inquiries of the last 30 days, views of the last 7 / 30 days,
 * the trend against the week before, the same period last year, season / festival boosts, the
 * "viewed together" pairs and per-region numbers. The result is stored on the product (rec_score,
 * rec_reasons) so admins can see why a product is recommended.
 *
 * Per visitor (request time): the stored score plus their region, the season in their region, the
 * products and collections they looked at before and what similar visitors viewed. Campaign
 * products always come first. Products without an image and excluded products are never used.
 */
class Recommendations
{
    public const W_INQUIRY = 10.0;

    public const W_VIEW7 = 1.0;

    public const W_VIEW30 = 0.25;

    public const W_TREND = 5.0;

    public const W_LAST_YEAR = 2.0;

    /** Recalculates the stored numbers for every product. @return int products updated */
    public static function refresh(): int
    {
        $since30 = now()->subDays(30);
        $since7 = now()->subDays(7);
        $since14 = now()->subDays(14);

        $inquiries = DB::table('lead_items')->join('leads', 'leads.id', '=', 'lead_items.lead_id')
            ->where('leads.status', '!=', 'spam')->where('leads.created_at', '>=', $since30)->whereNotNull('lead_items.product_id')
            ->groupBy('lead_items.product_id')->pluck(DB::raw('count(distinct leads.id)'), 'lead_items.product_id');
        $views = fn ($from, $to = null) => Event::where('type', 'product_view')->where('created_at', '>=', $from)
            ->when($to, fn ($q) => $q->where('created_at', '<', $to))->whereNotNull('product_id')
            ->groupBy('product_id')->pluck(DB::raw('count(*)'), 'product_id');
        $views7 = $views($since7);
        $viewsPrev7 = $views($since14, $since7);
        $views30 = $views($since30);
        $lastYear = $views(now()->subYear()->subDays(15), now()->subYear()->addDays(15));
        $seasons = SeasonBoost::where('is_active', true)->get()->filter->isOn();

        $count = 0;
        Product::query()->select(['id', 'category_id', 'is_featured'])->chunkById(200, function ($products) use ($inquiries, $views7, $viewsPrev7, $views30, $lastYear, $seasons, &$count) {
            foreach ($products as $product) {
                $i = (int) ($inquiries[$product->id] ?? 0);
                $v7 = (int) ($views7[$product->id] ?? 0);
                $prev = (int) ($viewsPrev7[$product->id] ?? 0);
                $v30 = (int) ($views30[$product->id] ?? 0);
                $trend = $v7 >= 3 ? round(($v7 - $prev) / max(3, $prev), 2) : 0;
                $reasons = array_filter([
                    $i ? "{$i} inquiries in 30 days" : null,
                    $v7 ? "{$v7} views this week" : null,
                    $trend > 0.2 ? 'Trending (+'.round($trend * 100).'% views)' : null,
                    ! empty($lastYear[$product->id]) ? 'Popular this time last year' : null,
                ]);

                $season = 0.0;
                foreach ($seasons as $boost) {
                    if (! $boost->regions && (in_array($product->id, (array) $boost->product_ids) || in_array($product->category_id, (array) $boost->category_ids))) {
                        $season += $boost->boost;
                        $reasons[] = 'Season: '.$boost->name;
                    }
                }

                $score = self::W_INQUIRY * $i + self::W_VIEW7 * $v7 + self::W_VIEW30 * $v30 + self::W_TREND * max(0, $trend)
                    + self::W_LAST_YEAR * min(20, (int) ($lastYear[$product->id] ?? 0)) + $season + ($product->is_featured ? 3 : 0);

                Product::whereKey($product->id)->update([
                    'inquiries_30d' => $i, 'views_7d' => $v7, 'views_30d' => $v30, 'trend_score' => $trend,
                    'rec_score' => round($score, 2), 'rec_reasons' => json_encode(array_values($reasons)),
                ]);
                $count++;
            }
        });

        self::refreshAffinities();
        self::refreshRegions();

        return $count;
    }

    /** "Visitors who viewed this also viewed" (similar visitors, last 90 days). */
    public static function refreshAffinities(): void
    {
        $views = Event::where('type', 'product_view')->where('created_at', '>=', now()->subDays(90))->whereNotNull('product_id')
            ->select('visitor_id', 'product_id')->distinct()->limit(200000)->get()->groupBy('visitor_id');

        $pairs = [];
        foreach ($views as $rows) {
            $ids = $rows->pluck('product_id')->unique()->take(30)->values()->all();
            foreach ($ids as $a) {
                foreach ($ids as $b) {
                    if ($a !== $b) {
                        $pairs[$a][$b] = ($pairs[$a][$b] ?? 0) + 1;
                    }
                }
            }
        }

        DB::table('product_affinities')->delete();
        $insert = [];
        foreach ($pairs as $a => $related) {
            arsort($related);
            foreach (array_slice($related, 0, 12, true) as $b => $score) {
                $insert[] = ['product_id' => $a, 'related_id' => $b, 'score' => $score];
            }
        }
        foreach (array_chunk($insert, 500) as $chunk) {
            DB::table('product_affinities')->insert($chunk);
        }
    }

    /** Views and inquiries per state (India) or country, for "Trending in your region". */
    public static function refreshRegions(): void
    {
        $since = now()->subDays(30);
        $views = Event::query()->join('visitors', 'visitors.id', '=', 'events.visitor_id')
            ->where('events.type', 'product_view')->where('events.created_at', '>=', $since)->whereNotNull('events.product_id')
            ->selectRaw("events.product_id, COALESCE(visitors.state, visitors.country) as region, count(*) as n")
            ->groupBy('events.product_id', 'region')->havingRaw('region is not null')->get();
        $inquiries = DB::table('lead_items')->join('leads', 'leads.id', '=', 'lead_items.lead_id')
            ->leftJoin('visitors', 'visitors.id', '=', 'leads.visitor_id')
            ->where('leads.status', '!=', 'spam')->where('leads.created_at', '>=', $since)->whereNotNull('lead_items.product_id')
            ->selectRaw('lead_items.product_id, COALESCE(leads.state, visitors.state, visitors.country) as region, count(distinct leads.id) as n')
            ->groupBy('lead_items.product_id', 'region')->havingRaw('region is not null')->get();

        $rows = [];
        foreach ($views as $v) {
            $rows[$v->product_id.'|'.$v->region] = ['product_id' => $v->product_id, 'region' => mb_substr($v->region, 0, 100), 'views_30d' => $v->n, 'inquiries_30d' => 0];
        }
        foreach ($inquiries as $i) {
            $key = $i->product_id.'|'.$i->region;
            $rows[$key] = ($rows[$key] ?? ['product_id' => $i->product_id, 'region' => mb_substr($i->region, 0, 100), 'views_30d' => 0, 'inquiries_30d' => 0]);
            $rows[$key]['inquiries_30d'] = $i->n;
        }

        DB::table('product_region_stats')->delete();
        $insert = array_map(fn ($r) => $r + ['score' => $r['views_30d'] + 10 * $r['inquiries_30d']], array_values($rows));
        foreach (array_chunk($insert, 500) as $chunk) {
            DB::table('product_region_stats')->insert($chunk);
        }
    }

    /** Products eligible for top rows and recommendations (complete, visible, not excluded). */
    public static function eligible(): Builder
    {
        return Product::visible()->whereNotNull('products.image')->where('products.image', '!=', '')->where('products.exclude_from_recommendations', false);
    }

    /**
     * Personal recommendations for this visitor.
     *
     * @param  list<int>  $exclude
     * @return Collection<int, Product>
     */
    public static function forVisitor(Request $request, int $limit = 8, array $exclude = []): Collection
    {
        $geo = GeoIp::locate($request);
        $region = $geo['state'] ?: $geo['country'];
        $scores = [];
        $reasons = [];
        $add = function ($id, $points, $why) use (&$scores, &$reasons) {
            $scores[$id] = ($scores[$id] ?? 0) + $points;
            $reasons[$id] ??= $why;
        };

        // Campaign products first (requirements 7.2).
        $campaign = CampaignResolver::current($request);
        foreach ($campaign?->recommendedIds() ?? [] as $pos => $id) {
            $add($id, 1000 - $pos, 'Campaign: '.$campaign->name);
        }

        // The visitor's own history, and what similar visitors viewed.
        $visitor = rescue(fn () => app(Tracker::class)->visitor($request, create: false), null, report: false);
        if ($visitor) {
            $seen = Event::where('visitor_id', $visitor->id)->where('type', 'product_view')->whereNotNull('product_id')
                ->latest('created_at')->limit(40)->pluck('product_id')->countBy();
            foreach ($seen as $id => $n) {
                $add($id, 30 + 5 * $n, 'You viewed this');
            }
            if ($seen->isNotEmpty()) {
                DB::table('product_affinities')->whereIn('product_id', $seen->keys())->get()
                    ->each(fn ($row) => $add($row->related_id, 4 * $row->score, 'Viewed by people with similar interests'));
                $cats = Product::whereIn('id', $seen->keys())->pluck('category_id')->unique();
                Product::visible()->whereIn('category_id', $cats)->pluck('id')->each(fn ($id) => $add($id, 8, 'From a collection you looked at'));
            }
        }

        // Region and season in the visitor's region.
        if ($region) {
            DB::table('product_region_stats')->where('region', $region)->orderByDesc('score')->limit(20)->get()
                ->each(fn ($row) => $add($row->product_id, min(60, $row->score), 'Trending in '.$region));
            SeasonBoost::where('is_active', true)->get()->filter(fn ($b) => $b->isOn() && $b->regions && $b->appliesTo($geo['state'], $geo['country']))
                ->each(function ($b) use ($add) {
                    Product::visible()->where(fn ($q) => $q->whereIn('id', (array) $b->product_ids)->orWhereIn('category_id', (array) $b->category_ids))
                        ->pluck('id')->each(fn ($id) => $add($id, $b->boost, 'Popular this season'));
                });
        }

        $candidates = self::eligible()->whereNotIn('products.id', $exclude)
            ->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
            ->orderByDesc('rec_score')->orderByDesc('is_featured')->orderBy('sort')
            ->limit(max(60, $limit * 4))->get()
            ->when($scores, fn ($c) => $c->merge(self::eligible()->whereIn('products.id', array_keys($scores))->whereNotIn('products.id', $exclude)->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])->get())->unique('id'));

        return $candidates
            ->sortByDesc(fn (Product $p) => ($scores[$p->id] ?? 0) + $p->rec_score)
            ->take($limit)
            ->each(fn (Product $p) => $p->setAttribute('rec_reason', $reasons[$p->id] ?? ($p->rec_reasons[0] ?? 'Popular with buyers')))
            ->values();
    }

    /** Most inquired (the B2B "best sellers"), complete products only; falls back to featured. */
    public static function topInquired(int $limit = 8): Collection
    {
        return self::eligible()->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
            ->orderByRaw('CASE WHEN pin_position IS NULL THEN 1 ELSE 0 END')->orderBy('pin_position')
            ->orderByDesc('inquiries_30d')->orderByDesc('is_featured')->orderByDesc('rec_score')->orderBy('sort')
            ->limit($limit)->get();
    }

    /** Trending: fastest-growing views, then most viewed this week. */
    public static function trending(int $limit = 8, array $exclude = []): Collection
    {
        return self::eligible()->whereNotIn('products.id', $exclude)->with(['category:id,name,slug,icon', 'variants:id,product_id,label'])
            ->orderByDesc('trend_score')->orderByDesc('views_7d')->orderByDesc('views_30d')->orderByDesc('created_at')
            ->limit($limit)->get();
    }
}
