<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Visit;
use Illuminate\Support\Collection;

/**
 * Reads the tracking tables back as a story: visits with their events,
 * engagement per product and headline numbers.
 */
class Journey
{
    /** Weights for "products of interest". */
    private const WEIGHTS = ['link_open' => 3, 'product_view' => 1, 'add_to_cart' => 5, 'inquiry_open' => 5, 'inquiry_step' => 3, 'calculator_use' => 3, 'whatsapp_click' => 4, 'call_click' => 4, 'quote_click' => 3, 'document_download' => 3, 'lead' => 10];

    /**
     * @param  list<int>  $visitorIds
     * @return Collection<int, Visit>
     */
    public static function visits(array $visitorIds, int $limit = 30, $before = null): Collection
    {
        if (! $visitorIds) {
            return collect();
        }

        return Visit::whereIn('visitor_id', $visitorIds)
            ->when($before, fn ($q) => $q->where('started_at', '<=', $before))
            ->with(['events' => fn ($q) => $q->when($before, fn ($e) => $e->where('created_at', '<=', $before))
                ->with(['product:id,name,slug', 'category:id,name,slug', 'lead:id,reference,type', 'trackedLink:id,label,channel,created_by', 'trackedLink.creator:id,name'])])
            ->orderByDesc('started_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  list<int>  $visitorIds
     * @return array{first_seen: mixed, last_seen: mixed, visits: int, pageviews: int, seconds: int, returning: bool, devices: list<string>, sources: list<string>}
     */
    public static function stats(array $visitorIds): array
    {
        $visits = $visitorIds ? Visit::whereIn('visitor_id', $visitorIds)->get(['started_at', 'last_activity_at', 'pageviews', 'device', 'source']) : collect();

        return [
            'first_seen' => $visits->min('started_at'),
            'last_seen' => $visits->max('last_activity_at'),
            'visits' => $visits->count(),
            'pageviews' => (int) $visits->sum('pageviews'),
            'seconds' => $visitorIds ? (int) Event::whereIn('visitor_id', $visitorIds)->sum('duration') : 0,
            'returning' => $visits->count() > 1,
            'devices' => $visits->pluck('device')->filter()->unique()->values()->all(),
            'sources' => $visits->pluck('source')->filter()->unique()->values()->all(),
        ];
    }

    /**
     * Products ranked by engagement: views, time spent, cart adds, clicks, enquiries.
     *
     * @param  list<int>  $visitorIds
     */
    public static function interests(array $visitorIds, int $limit = 10): Collection
    {
        if (! $visitorIds) {
            return collect();
        }

        return Event::whereIn('visitor_id', $visitorIds)
            ->whereNotNull('product_id')
            ->with('product:id,name,slug')
            ->get(['id', 'product_id', 'type', 'duration', 'created_at'])
            ->groupBy('product_id')
            ->map(function (Collection $events) {
                $views = $events->where('type', 'product_view');
                $seconds = (int) $views->sum('duration');
                $score = $events->sum(fn ($e) => self::WEIGHTS[$e->type] ?? 0) + intdiv($seconds, 30);

                return [
                    'product' => $events->first()->product,
                    'views' => $views->count(),
                    'seconds' => $seconds,
                    'cart' => $events->whereIn('type', ['add_to_cart', 'inquiry_open'])->count(),
                    'clicks' => $events->whereIn('type', ['whatsapp_click', 'call_click', 'quote_click'])->count(),
                    'enquired' => $events->where('type', 'lead')->isNotEmpty(),
                    'last' => $events->max('created_at'),
                    'score' => $score,
                ];
            })
            ->filter(fn ($row) => $row['product'])
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /**
     * Activity per day for the customer chart: pages viewed and "interest" actions.
     *
     * @return list<array{date: string, label: string, views: int, actions: int}>
     */
    public static function daily(array $visitorIds, int $days = 30): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = $visitorIds ? Event::whereIn('visitor_id', $visitorIds)->where('created_at', '>=', $from)->get(['type', 'created_at'])
            ->groupBy(fn ($e) => $e->created_at->toDateString()) : collect();

        $out = [];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $events = $rows->get($d->toDateString(), collect());
            $out[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d M'),
                'views' => $events->whereIn('type', ['page_view', 'product_view', 'category_view', 'search'])->count(),
                'actions' => $events->whereNotIn('type', ['page_view', 'product_view', 'category_view', 'search'])->count(),
            ];
        }

        return $out;
    }

    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.'s';
        }
        if ($seconds < 3600) {
            return intdiv($seconds, 60).'m '.($seconds % 60).'s';
        }

        return intdiv($seconds, 3600).'h '.intdiv($seconds % 3600, 60).'m';
    }
}
