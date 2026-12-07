<?php

namespace App\Http\Middleware;

use App\Support\Tracker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records a page view for every successful public HTML page. The event
 * reference is handed to the page so the browser can later report time on
 * page and scroll depth for it.
 */
class TrackVisit
{
    public function __construct(private Tracker $tracker) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Opted out: drop the tracking cookies too.
        if ($request->cookie(Tracker::CONSENT_COOKIE) === 'no' && $request->cookie(Tracker::VISITOR_COOKIE)) {
            Cookie::queue(Cookie::forget(Tracker::VISITOR_COOKIE));
            Cookie::queue(Cookie::forget(Tracker::VISIT_COOKIE));
        }

        if (! $request->isMethod('GET') || $request->expectsJson() || ! $this->tracker->shouldTrack($request)) {
            return $next($request);
        }

        $ref = (string) Str::ulid();
        View::share('trackRef', $ref);

        $response = $next($request);

        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $this->tracker->pageView($request, $ref);
        }

        return $response;
    }
}
