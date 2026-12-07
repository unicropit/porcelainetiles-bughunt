<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Visit;

/**
 * 0–100 score per customer from the last 30 days, so sales can call the
 * warmest people first. Rules are listed in RULES and shown in the admin.
 */
class LeadScore
{
    public const HOT = 60;

    public const WARM = 25;

    /** [label, points each, maximum] */
    public const RULES = [
        'long_view' => ['Read a product page for 60s or more', 10, 30],
        'product_view' => ['Viewed a product', 2, 20],
        'inquiry_open' => ['Opened or answered an inquiry', 15, 30],
        'contact_click' => ['Clicked WhatsApp or call', 25, 50],
        'document_download' => ['Downloaded a document', 10, 20],
        'link_open' => ['Opened a tracked link', 15, 30],
        'quote_view' => ['Looked at a quotation', 20, 40],
        'return_visit' => ['Came back within 7 days', 40, 40],
        'lead' => ['Sent an enquiry', 30, 30],
        'quote_lead' => ['Inquiry for a product', 10, 10],
    ];

    /** Hot / warm thresholds (Settings → Lead scoring). */
    public static function hot(): int
    {
        return (int) rescue(fn () => app(Settings::class)->get('score_hot', self::HOT), self::HOT, report: false) ?: self::HOT;
    }

    public static function warm(): int
    {
        return min(self::hot() - 1, (int) rescue(fn () => app(Settings::class)->get('score_warm', self::WARM), self::WARM, report: false) ?: self::WARM);
    }

    /**
     * RULES with the points set in Settings → Lead scoring. The cap keeps the same number of
     * counted actions (e.g. "WhatsApp or call" counts twice at most).
     *
     * @return array<string, array{0: string, 1: int, 2: int}>
     */
    public static function rules(): array
    {
        $settings = rescue(fn () => app(Settings::class), null, report: false);
        $rules = [];
        foreach (self::RULES as $key => [$label, $each, $max]) {
            $points = $settings ? $settings->get('score_'.$key) : null;
            $points = $points === null || $points === '' ? $each : max(0, min(100, (int) $points));
            $rules[$key] = [$label, $points, (int) round($max / max(1, $each)) * $points];
        }

        return $rules;
    }

    public static function calculate(Customer $customer): int
    {
        $since = now()->subDays(30);
        $visitorIds = $customer->visitors()->pluck('id');

        $events = $visitorIds->isEmpty() ? collect() : Event::whereIn('visitor_id', $visitorIds)
            ->where('created_at', '>=', $since)
            ->get(['type', 'duration', 'created_at']);

        $counts = [
            'long_view' => $events->where('type', 'product_view')->where('duration', '>=', 60)->count(),
            'product_view' => $events->where('type', 'product_view')->count(),
            'inquiry_open' => $events->whereIn('type', ['inquiry_open', 'inquiry_step', 'add_to_cart'])->count(),
            'contact_click' => $events->whereIn('type', ['whatsapp_click', 'call_click'])->count(),
            'document_download' => $events->where('type', 'document_download')->count(),
            'link_open' => $events->where('type', 'link_open')->count(),
            'quote_view' => $events->where('type', 'quote_view')->count(),
            'return_visit' => self::returnedWithinAWeek($visitorIds->all(), $since) ? 1 : 0,
            'lead' => $customer->leads()->where('status', '!=', 'spam')->where('created_at', '>=', $since)->exists() ? 1 : 0,
            'quote_lead' => $customer->leads()->whereIn('type', ['quote', 'product'])->where('created_at', '>=', $since)->exists() ? 1 : 0,
        ];

        $score = 0;
        foreach (self::rules() as $key => [, $each, $max]) {
            $score += min($max, $counts[$key] * $each);
        }

        // Cooling off: nothing for two weeks costs points, a month halves it.
        $last = collect([$events->max('created_at'), $customer->last_lead_at])->filter()->max();
        if ($last && $last->lt(now()->subDays(14))) {
            $score -= 20;
        } elseif ($last && $last->lt(now()->subDays(30))) {
            $score = intdiv($score, 2);
        }

        return max(0, min(100, $score));
    }

    public static function refresh(Customer $customer): int
    {
        $score = self::calculate($customer);
        $customer->forceFill(['score' => $score, 'score_updated_at' => now()])->saveQuietly();

        return $score;
    }

    public static function refreshAll(): int
    {
        $n = 0;
        Customer::query()->chunkById(200, function ($customers) use (&$n) {
            foreach ($customers as $customer) {
                self::refresh($customer);
                $n++;
            }
        });

        return $n;
    }

    public static function temperature(int $score): string
    {
        return $score > self::hot() ? 'hot' : ($score >= self::warm() ? 'warm' : 'cold');
    }

    private static function returnedWithinAWeek(array $visitorIds, $since): bool
    {
        if (! $visitorIds) {
            return false;
        }

        $starts = Visit::whereIn('visitor_id', $visitorIds)->where('started_at', '>=', $since)->orderBy('started_at')->pluck('started_at');

        for ($i = 2; $i < $starts->count(); $i++) {
            $gap = $starts[$i - 1]->diffInHours($starts[$i]);
            if ($gap >= 1 && $gap <= 24 * 7) {
                return true;
            }
        }

        return false;
    }
}
