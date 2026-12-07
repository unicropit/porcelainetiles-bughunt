<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Settings → Tracking & tags (requirements 10): which tags load, when (consent), their CSP hosts and
 * the server-side copies of lead conversions (Meta Conversions API, GA4 Measurement Protocol).
 */
class TagManager
{
    /** Vendor => [hosts for script-src/connect-src/img-src/frame-src]. */
    private const HOSTS = [
        'gtm' => ['https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.g.doubleclick.net', 'https://www.google.com', 'https://*.googleadservices.com'],
        'ga4' => ['https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com'],
        'ads' => ['https://www.googletagmanager.com', 'https://*.googleadservices.com', 'https://*.g.doubleclick.net', 'https://www.google.com'],
        'meta' => ['https://connect.facebook.net', 'https://www.facebook.com'],
        'linkedin' => ['https://snap.licdn.com', 'https://px.ads.linkedin.com'],
        'clarity' => ['https://www.clarity.ms', 'https://*.clarity.ms'],
        'bing' => ['https://bat.bing.com'],
        'tiktok' => ['https://analytics.tiktok.com'],
        'hotjar' => ['https://static.hotjar.com', 'https://script.hotjar.com', 'https://*.hotjar.com', 'https://*.hotjar.io', 'wss://*.hotjar.com'],
    ];

    /** Tag config for the browser loader (only tags with a valid ID). */
    public static function config(): array
    {
        $s = app(Settings::class);
        $gtm = (string) $s->get('gtm_id');
        $inGtm = $gtm !== '' && $s->get('google_in_gtm') === '1';

        return array_filter([
            'gtm' => $gtm ?: null,
            'ga4' => ! $inGtm ? ($s->get('ga4_measurement_id') ?: null) : null,
            'ads' => ! $inGtm ? ($s->get('google_ads_id') ?: null) : null,
            'adsLabel' => $s->get('google_ads_lead_label') ?: null,
            'meta' => $s->get('meta_pixel_id') ?: null,
            'linkedin' => $s->get('linkedin_partner_id') ?: null,
            'linkedinConversion' => $s->get('linkedin_conversion_id') ?: null,
            'clarity' => $s->get('clarity_id') ?: null,
            'bing' => $s->get('bing_uet_id') ?: null,
            'tiktok' => $s->get('tiktok_pixel_id') ?: null,
            'hotjar' => $s->get('hotjar_id') ?: null,
        ]);
    }

    public static function any(): bool
    {
        $s = app(Settings::class);

        return self::config() !== [] || trim((string) $s->get('custom_head_code')) !== '' || trim((string) $s->get('custom_body_code')) !== '';
    }

    public static function needsConsent(): bool
    {
        return app(Settings::class)->get('tags_consent', 'unless_declined') === 'after_consent';
    }

    /** May tags run for this request right now (server-side decision; the browser re-checks on consent)? */
    public static function allowed(Request $request): bool
    {
        $choice = $request->cookie(Tracker::CONSENT_COOKIE);

        return $choice !== 'no' && (! self::needsConsent() || $choice === 'yes');
    }

    /** @return list<string> extra CSP hosts for the enabled tags and custom code */
    public static function cspHosts(): array
    {
        try {
            $config = self::config();
            $hosts = [];
            foreach (array_keys(self::HOSTS) as $vendor) {
                if (! empty($config[$vendor]) || ($vendor === 'ads' && ! empty($config['adsLabel']) && ! empty($config['gtm']))) {
                    $hosts = array_merge($hosts, self::HOSTS[$vendor]);
                }
            }
            $custom = preg_split('/\s+/', trim((string) app(Settings::class)->get('custom_code_hosts'))) ?: [];

            return array_values(array_unique(array_filter(array_merge($hosts, $custom))));
        } catch (Throwable) {
            return [];
        }
    }

    /* ---------- Server-side conversions ---------- */

    /** Sends the lead to Meta CAPI and GA4 MP (after the response, never slowing the visitor down). */
    public static function serverLead(Lead $lead, Request $request): void
    {
        if (! self::allowed($request) || $lead->status === 'spam') {
            return;
        }
        $s = app(Settings::class);
        $context = [
            'ip' => $request->ip(),
            'ua' => (string) $request->userAgent(),
            'url' => (string) ($lead->page_url ?: $request->headers->get('referer') ?: url('/')),
            'fbp' => $request->cookie('_fbp'),
            'fbc' => $request->cookie('_fbc'),
            'ga' => $request->cookie('_ga'),
        ];

        if ($s->get('meta_capi_enabled') === '1' && $s->get('meta_pixel_id') && config('services.meta_capi.token')) {
            dispatch(fn () => self::sendMeta($lead->fresh() ?? $lead, $context))->afterResponse();
        }
        if ($s->get('ga4_mp_enabled') === '1' && $s->get('ga4_measurement_id') && config('services.ga4_mp.secret')) {
            dispatch(fn () => self::sendGa4($lead->fresh() ?? $lead, $context))->afterResponse();
        }
    }

    public static function sendMeta(Lead $lead, array $ctx): bool
    {
        $pixel = (string) app(Settings::class)->get('meta_pixel_id');
        $hash = fn (?string $v) => $v ? hash('sha256', mb_strtolower(trim($v))) : null;
        $phone = preg_replace('/\D+/', '', (string) $lead->phone);

        $payload = ['data' => [[
            'event_name' => 'Lead',
            'event_time' => $lead->created_at?->getTimestamp() ?? time(),
            'event_id' => $lead->reference, // same ID as the browser pixel → counted once
            'action_source' => 'website',
            'event_source_url' => $ctx['url'],
            'user_data' => array_filter([
                'em' => $hash($lead->email) ? [$hash($lead->email)] : null,
                'ph' => $phone ? [hash('sha256', $phone)] : null,
                'country' => $hash(strtolower((string) ($lead->country_code ?: 'in'))) ? [$hash(strtolower((string) ($lead->country_code ?: 'in')))] : null,
                'client_ip_address' => $ctx['ip'],
                'client_user_agent' => $ctx['ua'],
                'fbp' => $ctx['fbp'],
                'fbc' => $ctx['fbc'],
            ]),
            'custom_data' => ['lead_type' => $lead->type],
        ]]];

        return self::post('meta_capi', "https://graph.facebook.com/v20.0/{$pixel}/events?access_token=".urlencode((string) config('services.meta_capi.token')), $payload, $lead);
    }

    public static function sendGa4(Lead $lead, array $ctx): bool
    {
        $id = (string) app(Settings::class)->get('ga4_measurement_id');
        // _ga cookie "GA1.1.123.456" → client id "123.456"; else a stable id from the lead.
        $clientId = preg_match('/^GA\d\.\d\.(\d+\.\d+)$/', (string) $ctx['ga'], $m) ? $m[1] : sprintf('%u.%u', crc32($lead->reference), $lead->created_at?->getTimestamp() ?? time());

        return self::post('ga4_mp', "https://www.google-analytics.com/mp/collect?measurement_id={$id}&api_secret=".urlencode((string) config('services.ga4_mp.secret')), [
            'client_id' => $clientId,
            'events' => [['name' => 'generate_lead', 'params' => ['lead_type' => $lead->type, 'transaction_id' => $lead->reference, 'page_location' => $ctx['url']]]],
        ], $lead);
    }

    private static function post(string $channel, string $url, array $payload, Lead $lead): bool
    {
        try {
            $response = Http::timeout(8)->asJson()->post($url, $payload);
            $ok = $response->successful();
            NotificationLog::create(['channel' => $channel, 'recipient' => $channel === 'meta_capi' ? 'Meta Conversions API' : 'GA4 Measurement Protocol', 'subject' => 'Lead '.$lead->reference, 'event' => 'conversion.lead', 'related_type' => Lead::class, 'related_id' => $lead->id, 'status' => $ok ? 'sent' : 'failed', 'error' => $ok ? null : mb_substr($response->body(), 0, 480), 'created_at' => now()]);

            return $ok;
        } catch (Throwable $e) {
            rescue(fn () => NotificationLog::create(['channel' => $channel, 'recipient' => $channel, 'subject' => 'Lead '.$lead->reference, 'event' => 'conversion.lead', 'related_type' => Lead::class, 'related_id' => $lead->id, 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 480), 'created_at' => now()]), report: false);

            return false;
        }
    }
}
