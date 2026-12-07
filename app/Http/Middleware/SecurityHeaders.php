<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers (also set in .htaccess; this covers servers without mod_headers),
 * no caching or indexing of private pages, and "noindex" everywhere until go-live.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()', false);
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }
        // Browsers only run scripts from this site and the few services it uses (analytics, Turnstile, maps).
        $type = (string) $headers->get('Content-Type');
        $page = ! $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse && ! $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            && ! $response instanceof \Symfony\Component\HttpFoundation\JsonResponse && ($type === '' || str_contains($type, 'text/html'));
        if ($page && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', self::csp($request));
        }

        $admin = config('unicrop.admin_path');
        $private = $request->is($admin, $admin.'/*', 'install', 'install/*', 'quote/*', 'l/*', 'account', 'account/*', 'login', 'login/*');
        if ($private) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif (! self::indexingAllowed()) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    public static function csp(Request $request): string
    {
        // Hosts of the tags switched on in Settings → Tracking & tags (and custom code).
        $tags = implode(' ', \App\Support\TagManager::cspHosts());
        $tagsHttp = implode(' ', array_filter(\App\Support\TagManager::cspHosts(), fn ($h) => str_starts_with($h, 'https://')));

        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://challenges.cloudflare.com {$tagsHttp}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: https:",
            "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://challenges.cloudflare.com {$tags}",
            "frame-src https://www.google.com https://maps.google.com https://challenges.cloudflare.com https://www.youtube-nocookie.com https://www.youtube.com https://player.vimeo.com https://www.googletagmanager.com {$tagsHttp}",
            "media-src 'self' https:",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            $request->isSecure() ? 'upgrade-insecure-requests' : null,
        ]));
    }

    public static function indexingAllowed(): bool
    {
        return (bool) rescue(fn () => app(Settings::class)->get('allow_indexing'), false, report: false);
    }
}
