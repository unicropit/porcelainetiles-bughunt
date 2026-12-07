<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Product;
use App\Support\Tracker;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Beacon endpoint for what only the browser knows: time on page, scroll
 * depth and clicks on WhatsApp / call / email / downloads.
 */
class TrackController extends Controller
{
    public function __invoke(Request $request, Tracker $tracker)
    {
        if (! $tracker->shouldTrack($request)) {
            return response()->noContent();
        }

        // Only browsers that already have a visitor token can report.
        $visitor = $tracker->visitor($request, create: false);

        if (! $visitor) {
            return response()->noContent();
        }

        if ($request->filled('ref')) {
            $event = Event::where('ref', (string) $request->input('ref'))->where('visitor_id', $visitor->id)->first();

            if ($event) {
                $event->forceFill([
                    'duration' => max((int) $event->duration, min(3600, max(0, (int) $request->input('duration')))),
                    'scroll' => max((int) $event->scroll, min(100, max(0, (int) $request->input('scroll')))),
                ])->save();
            }
        }

        $type = (string) $request->input('type');

        if (in_array($type, Event::CLIENT_TYPES, true)) {
            $productId = (int) $request->input('product');

            $tracker->record($request, $type, [
                'product_id' => $productId && Product::whereKey($productId)->exists() ? $productId : null,
                'value' => Str::limit((string) $request->input('href'), 250, '') ?: null,
                'path' => Str::limit((string) (parse_url((string) $request->input('page'), PHP_URL_PATH) ?: '/'), 490, ''),
            ]);
        }

        return response()->noContent();
    }
}
