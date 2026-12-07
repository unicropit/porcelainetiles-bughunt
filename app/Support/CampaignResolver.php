<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Picks the campaign for this visitor (requirements 7.1): every selected criterion must match —
 * region (country / state / city from the IP), audience, day and time window, start and end date.
 * With several matches the highest priority wins. No match → the default banners.
 */
class CampaignResolver
{
    public static function current(Request $request): ?Campaign
    {
        if ($request->attributes->has('campaign')) {
            return $request->attributes->get('campaign');
        }

        $campaigns = rescue(fn () => Cache::remember('campaigns:active', 300, fn () => Campaign::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderByDesc('priority')->orderBy('id')->get()), collect(), report: false);

        $geo = GeoIp::locate($request);
        $audience = self::audience($request);
        $now = now();

        $match = $campaigns->first(fn (Campaign $c) => self::matches($c, $geo, $audience, $now));
        $request->attributes->set('campaign', $match);

        return $match;
    }

    /** @param array{country: string, state: ?string, city: ?string} $geo */
    public static function matches(Campaign $c, array $geo, array $audience, \Carbon\CarbonInterface $now): bool
    {
        $lower = fn ($list) => array_map(fn ($v) => mb_strtolower(trim((string) $v)), (array) $list);

        return (! $c->starts_at || $c->starts_at->lte($now))
            && (! $c->ends_at || $c->ends_at->gt($now))
            && (! $c->countries || in_array(mb_strtolower($geo['country']), $lower($c->countries), true))
            && (! $c->states || in_array(mb_strtolower((string) $geo['state']), $lower($c->states), true))
            && (! $c->cities || in_array(mb_strtolower((string) $geo['city']), $lower($c->cities), true))
            && (! $c->audience || array_intersect($c->audience, $audience))
            && (! $c->days || in_array((int) $now->dayOfWeek, array_map('intval', $c->days), true))
            && self::inWindow($c->time_from, $c->time_to, $now->format('H:i'));
    }

    /** Hero slides: the campaign's own banners, else the default ones. */
    public static function banners(Request $request): Collection
    {
        $campaign = self::current($request);
        $slides = $campaign ? rescue(fn () => $campaign->banners()->where('is_active', true)->get(), collect(), report: false) : collect();

        if ($slides->isEmpty()) {
            $slides = rescue(fn () => Banner::whereNull('campaign_id')->active()->get(), collect(), report: false);
        }

        return $slides;
    }

    /** @return list<string> the audience segments this visitor belongs to */
    public static function audience(Request $request): array
    {
        $customer = CustomerSession::current($request);
        $visitor = rescue(fn () => app(Tracker::class)->visitor($request, create: false), null, report: false);
        $segments = [($visitor && $visitor->visits_count > 1) || $customer ? 'returning' : 'new'];

        if ($customer) {
            $segments[] = 'customer';
            if ($customer->company || $customer->gst_number || $customer->leads()->whereIn('type', ['business', 'dealer', 'bulk'])->exists()) {
                $segments[] = 'business';
            }
        }

        return $segments;
    }

    private static function inWindow(?string $from, ?string $to, string $now): bool
    {
        if (! $from && ! $to) {
            return true;
        }
        $from = $from ?: '00:00';
        $to = $to ?: '23:59';

        return $from <= $to ? ($now >= $from && $now <= $to) : ($now >= $from || $now <= $to);
    }
}
