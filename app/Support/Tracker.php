<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Event;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Visit;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Throwable;

/**
 * First-party visitor tracking.
 *
 * - ub_vid: random visitor token — the "temporary token" (requirements 16.1). For an anonymous
 *   visitor it is a session cookie: when the browser closes or the visit times out without contact
 *   details, the visitor is anonymised (Retention::purgeAnonymous). Once they submit a form or open
 *   a personal link it becomes a 2-year cookie and everything stays on their customer record.
 * - ub_sid: current visit id, renewed on every hit, expires after 30 idle minutes.
 * - ub_consent: "no" switches tracking off for that browser.
 */
class Tracker
{
    public const VISITOR_COOKIE = 'ub_vid';

    public const VISIT_COOKIE = 'ub_sid';

    public const CONSENT_COOKIE = 'ub_consent';

    public const VISIT_TIMEOUT_MINUTES = 30;

    private const SKIP = ['install', 'install/*', 'search/suggest', 'sitemap.xml', 'robots.txt', 'up', 'site.webmanifest', 'llms.txt'];

    public function shouldTrack(Request $request): bool
    {
        $admin = config('unicrop.admin_path');
        if ($request->cookie(self::CONSENT_COOKIE) === 'no' || $request->is(...self::SKIP) || $request->is($admin, $admin.'/*')) {
            return false;
        }

        if (! rescue(fn () => (bool) app(Settings::class)->get('tracking_enabled', '1'), true, report: false)) {
            return false;
        }

        if (UserAgent::isBot($request->userAgent())) {
            return false;
        }

        // The team browsing the site shouldn't show up as visitors.
        return ! rescue(fn () => auth()->check(), false, report: false);
    }

    /**
     * The visitor for this browser, created (with its cookie) when missing.
     */
    public function visitor(Request $request, bool $create = true): ?Visitor
    {
        if ($request->attributes->has('tracker.visitor')) {
            return $request->attributes->get('tracker.visitor');
        }

        $token = (string) $request->cookie(self::VISITOR_COOKIE);
        $visitor = Str::isUuid($token) ? Visitor::where('token', $token)->first() : null;

        if (! $visitor && $create) {
            $geo = GeoIp::locate($request);
            $visitor = Visitor::create([
                'token' => (string) Str::uuid(),
                'first_seen_at' => now(),
                'last_seen_at' => now(),
                'first_referrer' => $this->externalReferrer($request),
                'first_landing' => Str::limit($request->fullUrl(), 490, ''),
                'first_source' => $this->source($request),
                'country' => $geo['source'] !== 'default' ? $geo['country'] : $this->country($request),
                'state' => $geo['state'],
                'city' => $geo['city'],
                ...UserAgent::parse($request->userAgent()),
            ]);
            $this->queueCookie($visitor);
        }

        // Only remember a real visitor: a "don't create" lookup must not hide the visitor made later in this request.
        if ($visitor) {
            $request->attributes->set('tracker.visitor', $visitor);
        }

        return $visitor;
    }

    /**
     * The current visit; a new one starts after 30 idle minutes.
     */
    public function visit(Request $request, Visitor $visitor): Visit
    {
        if ($request->attributes->has('tracker.visit')) {
            return $request->attributes->get('tracker.visit');
        }

        $id = (int) $request->cookie(self::VISIT_COOKIE);
        $visit = $id ? Visit::where('id', $id)->where('visitor_id', $visitor->id)->first() : null;

        if (! $visit || $visit->last_activity_at->lt(now()->subMinutes(self::VISIT_TIMEOUT_MINUTES))) {
            $utm = collect(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])
                ->mapWithKeys(fn ($k) => [$k => Str::limit((string) $request->query($k), 140, '') ?: null]);

            $visit = $visitor->visits()->create([
                'started_at' => now(),
                'last_activity_at' => now(),
                'landing_url' => Str::limit($request->fullUrl(), 490, ''),
                'referrer' => $this->externalReferrer($request),
                'source' => $this->source($request),
                'ip_hash' => $request->ip() ? hash('sha256', $request->ip().config('app.key')) : null,
                ...$utm->all(),
                ...UserAgent::parse($request->userAgent()),
            ]);
            $visitor->increment('visits_count');
        } else {
            $visit->forceFill(['last_activity_at' => now()])->save();
        }

        $visitor->forceFill(['last_seen_at' => now()])->save();
        Cookie::queue(Cookie::make(self::VISIT_COOKIE, (string) $visit->id, self::VISIT_TIMEOUT_MINUTES, null, null, null, true, false, 'lax'));
        $request->attributes->set('tracker.visit', $visit);

        return $visit;
    }

    /**
     * Records an event for this browser. Never throws: tracking must not break the site.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function record(Request $request, string $type, array $attributes = [], ?string $ref = null): ?Event
    {
        if (! $this->shouldTrack($request)) {
            return null;
        }

        try {
            $visitor = $this->visitor($request);
            $visit = $this->visit($request, $visitor);

            if (in_array($type, ['page_view', 'product_view', 'category_view', 'search'], true)) {
                $visit->increment('pageviews');
                $visitor->increment('pageviews_count');
            }

            $event = Event::create([
                'ref' => $ref ?? (string) Str::ulid(),
                'visitor_id' => $visitor->id,
                'visit_id' => $visit->id,
                'type' => $type,
                'path' => Str::limit('/'.ltrim($request->path(), '/').($request->getQueryString() ? '?'.$request->getQueryString() : ''), 490, ''),
                'created_at' => now(),
                ...$attributes,
            ]);

            // Known customer did something that counts → keep their lead score fresh.
            if ($visitor->customer_id && ! in_array($type, ['page_view', 'category_view', 'search'], true) && ($customer = $visitor->customer()->first())) {
                LeadScore::refresh($customer);
            }

            return $event;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Server-side page view, called after the page rendered successfully.
     */
    public function pageView(Request $request, string $ref): void
    {
        $route = $request->route();
        $name = $route?->getName();
        $term = trim((string) $request->query('q'));

        $attributes = match ($name) {
            'products.show' => ['product_id' => Product::where('slug', $route->parameter('product'))->value('id')],
            'products.category' => ['category_id' => Category::where('slug', $route->parameter('category'))->value('id')],
            default => [],
        };

        if ($name === 'quote.show') {
            $attributes['value'] = Quotation::where('token', $route->parameter('token'))->value('number');
        }

        $type = match (true) {
            $name === 'quote.show' => 'quote_view',
            $name === 'products.show' => 'product_view',
            $term !== '' && in_array($name, ['products.index', 'products.category'], true) => 'search',
            $name === 'products.category' => 'category_view',
            default => 'page_view',
        };

        if ($type === 'search') {
            $attributes['value'] = Str::limit($term, 190, '');
        }

        $this->record($request, $type, $attributes, $ref);
    }

    /** Session cookie while anonymous, two years once the visitor is a known customer. */
    public function queueCookie(Visitor $visitor): void
    {
        Cookie::queue(Cookie::make(self::VISITOR_COOKIE, $visitor->token, $visitor->customer_id ? 60 * 24 * 730 : 0, null, null, null, true, false, 'lax'));
    }

    /** Links this browser (past and future activity) to a customer, e.g. after signing in. */
    public function identify(Request $request, \App\Models\Customer $customer): void
    {
        if (! $this->shouldTrack($request)) {
            return;
        }

        try {
            $visitor = $this->visitor($request);
            if ($visitor->customer_id !== $customer->id) {
                $visitor->forceFill(['customer_id' => $customer->id, 'anonymized_at' => null])->save();
            }
            $this->queueCookie($visitor);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Ties this browser (past and future activity) to the customer who just enquired.
     */
    public function attachLead(Request $request, Lead $lead): void
    {
        if (! $this->shouldTrack($request)) {
            if ($lead->customer) {
                LeadScore::refresh($lead->customer);
            }

            return;
        }

        try {
            $visitor = $this->visitor($request);

            if ($lead->customer_id && $visitor->customer_id !== $lead->customer_id) {
                $visitor->forceFill(['customer_id' => $lead->customer_id, 'anonymized_at' => null])->save();
            }
            $this->queueCookie($visitor);
            $lead->forceFill(['visitor_id' => $visitor->id])->save();

            $this->record($request, 'lead', [
                'lead_id' => $lead->id,
                'value' => $lead->reference,
                'product_id' => $lead->items()->value('product_id'),
            ]);

        } catch (Throwable $e) {
            report($e);
        }
    }

    public function externalReferrer(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer');
        $host = parse_url($referrer, PHP_URL_HOST);

        if (! $host || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return Str::limit($referrer, 490, '');
    }

    /**
     * Short source label: utm_source, else the referring site, else "direct".
     */
    public function source(Request $request): string
    {
        if ($utm = trim((string) $request->query('utm_source'))) {
            return Str::limit(Str::lower($utm), 90, '');
        }

        $host = parse_url((string) $this->externalReferrer($request), PHP_URL_HOST);

        if (! $host) {
            return 'direct';
        }

        $host = preg_replace('/^(www|m|l|lm)\./', '', Str::lower($host));

        return match (true) {
            str_contains($host, 'google.') => 'google',
            str_contains($host, 'bing.') => 'bing',
            str_contains($host, 'facebook.') || $host === 'fb.com' => 'facebook',
            str_contains($host, 'instagram.') => 'instagram',
            str_contains($host, 'youtube.') => 'youtube',
            str_contains($host, 'whatsapp.') || $host === 'wa.me' => 'whatsapp',
            str_contains($host, 'linkedin.') => 'linkedin',
            default => Str::limit($host, 90, ''),
        };
    }

    private function country(Request $request): ?string
    {
        $code = strtoupper((string) $request->headers->get('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }
}
