<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Visit;
use App\Models\Visitor;

/**
 * Privacy housekeeping: history of visitors who never enquired is deleted after
 * the months set in Settings → Tracking & privacy. Customers' journeys are kept.
 */
class Retention
{
    /**
     * Temporary visitor tokens (requirements 16.1): a visitor who never gave contact details and whose
     * session ended (browser closed / 30 minutes idle, plus a safety margin) is cut loose from their
     * token. Mode "anonymize" (default) keeps the page and product counts for the analytics charts but
     * removes everything that could identify the browser; mode "delete" removes the activity as well.
     *
     * @return int visitors handled
     */
    public static function purgeAnonymous(string $mode = 'anonymize', int $graceMinutes = 60): int
    {
        $cutoff = now()->subMinutes(Tracker::VISIT_TIMEOUT_MINUTES + $graceMinutes);
        $count = 0;

        do {
            $ids = Visitor::whereNull('customer_id')->whereNull('anonymized_at')->where('last_seen_at', '<', $cutoff)->limit(1000)->pluck('id');
            if ($ids->isEmpty()) {
                break;
            }

            if ($mode === 'delete') {
                Event::whereIn('visitor_id', $ids)->delete();
                Visit::whereIn('visitor_id', $ids)->delete();
                $count += Visitor::whereIn('id', $ids)->delete();

                continue;
            }

            Visit::whereIn('visitor_id', $ids)->update(['ip_hash' => null, 'utm_term' => null, 'utm_content' => null]);
            foreach ($ids as $id) {
                Visitor::whereKey($id)->update([
                    'token' => (string) \Illuminate\Support\Str::uuid(), // the old cookie can never match again
                    'first_referrer' => null,
                    'first_landing' => null,
                    'city' => null,
                    'anonymized_at' => now(),
                ]);
            }
            $count += $ids->count();
        } while ($ids->count() === 1000);

        return $count;
    }

    /** @return array{visitors: int, visits: int, events: int} */
    public static function prune(int $months): array
    {
        $cutoff = now()->subMonths(max(1, $months));
        $anonymous = Visitor::whereNull('customer_id')->select('id');

        $events = 0;
        do {
            $ids = Event::whereIn('visitor_id', $anonymous)->where('created_at', '<', $cutoff)->limit(5000)->pluck('id');
            $events += $ids->isEmpty() ? 0 : Event::whereIn('id', $ids)->delete();
        } while ($ids->count() === 5000);

        $visits = 0;
        do {
            $ids = Visit::whereIn('visitor_id', $anonymous)->where('last_activity_at', '<', $cutoff)->limit(5000)->pluck('id');
            $visits += $ids->isEmpty() ? 0 : Visit::whereIn('id', $ids)->delete();
        } while ($ids->count() === 5000);

        // Anonymous visitors not seen since the cutoff (their remaining rows cascade).
        $visitors = 0;
        do {
            $ids = Visitor::whereNull('customer_id')->where('last_seen_at', '<', $cutoff)->limit(2000)->pluck('id');
            $visitors += $ids->isEmpty() ? 0 : Visitor::whereIn('id', $ids)->delete();
        } while ($ids->count() === 2000);

        return compact('visitors', 'visits', 'events');
    }
}
