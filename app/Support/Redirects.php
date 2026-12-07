<?php

namespace App\Support;

use App\Models\MissingPath;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Redirects
{
    public const MAX_MISSING = 1000;

    /** A 301 for a GET that would be a 404, or null to show the normal 404 page. */
    public static function respond(Request $request): ?Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return null;
        }

        if ($city = self::cityPage($request)) {
            return redirect()->away($city, 301);
        }

        $redirect = rescue(fn () => Redirect::forRequest($request), null, report: false);
        if (! $redirect) {
            self::recordMissing($request);

            return null;
        }

        $target = $redirect->target();
        // Never loop back to the same address.
        if (Redirect::normalize($target) === Redirect::normalize($request->fullUrl())) {
            return null;
        }

        rescue(fn () => Redirect::whereKey($redirect->id)->update(['hits' => $redirect->hits + 1, 'last_hit_at' => now()]), null, report: false);

        return redirect()->away($target, 301);
    }

    /** Old script-generated city pages, e.g. /biofertilizer-supplier-in-adilabad → /category/biofertilizer-products. */
    private static function cityPage(Request $request): ?string
    {
        if (! preg_match('#^([a-z0-9-]+?)-supplier-[a-z0-9-]+$#', strtolower(trim($request->path(), '/')), $m)) {
            return null;
        }
        $category = config('unicrop.legacy_city_prefixes')[$m[1]] ?? null;

        return $category ? url('/category/'.$category) : null;
    }

    /** Remembers a not-found address (not files like .php probes or images) for Admin → Redirects. */
    private static function recordMissing(Request $request): void
    {
        $path = Redirect::normalize('/'.ltrim($request->path(), '/').($request->getQueryString() ? '?'.$request->getQueryString() : ''));
        if (strlen($path) > 255 || preg_match('#\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|txt|xml)$|^/(wp-|admin|install|\.)#i', $path)) {
            return;
        }

        rescue(function () use ($path, $request) {
            $row = MissingPath::firstOrNew(['path' => $path]);
            // Keep the table small: stop adding new addresses once it's full.
            if (! $row->exists && MissingPath::count() >= self::MAX_MISSING) {
                return;
            }
            $row->hits = $row->hits + 1;
            $row->last_hit_at = now();
            $row->referrer = $row->referrer ?: mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null;
            $row->save();
        }, null, report: false);
    }
}
