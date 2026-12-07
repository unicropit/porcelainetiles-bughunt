<?php

namespace App\Support;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Bot filter for every public form. Layers, cheapest first:
 *  1. hidden "website" field people never fill in (honeypot)
 *  2. signed timestamp: people take more than a couple of seconds, and forms expire after two days
 *  3. a field only the site's JavaScript fills in (most bots don't run JavaScript)
 *  4. bot user agents, links/HTML/script in the fields, repeats and too many forms from one address
 *  5. optional Cloudflare Turnstile (Settings → Security): a failed check is rejected outright
 * Layers 1–4 don't reject: the enquiry is stored under Leads → Spam with the reason, so a false
 * positive can still be answered. Spam never triggers alert emails.
 */
class SpamGuard
{
    public const MIN_SECONDS = 2;

    /** Most forms one address can send in a day before the rest count as spam. */
    public const DAILY_LIMIT = 20;

    private const BOT_AGENTS = '/curl|wget|python|httpclient|http-client|go-http|java\/|libwww|scrapy|okhttp|axios|node-fetch|headless|phantomjs|selenium|puppeteer|postman|insomnia|\bbot\b|spider|crawler/i';

    public static function token(?int $time = null): string
    {
        return Crypt::encryptString((string) ($time ?? time()));
    }

    /** The value the site's JavaScript writes into the "_js" field (see assets/js/site.js). */
    public static function jsProof(string $token): string
    {
        return 'ok'.strrev(substr($token, -12));
    }

    public static function isSpam(Request $request): bool
    {
        return self::reason($request) !== null;
    }

    /** Why this submission looks automated, or null when it looks human. */
    public static function reason(Request $request): ?string
    {
        if (filled($request->input('website'))) {
            return 'Hidden field filled in (bot)';
        }

        $token = (string) $request->input('_ts');
        try {
            $issued = (int) Crypt::decryptString($token);
        } catch (Throwable) {
            return 'Form not loaded from the website';
        }
        $age = time() - $issued;
        if ($age < self::MIN_SECONDS) {
            return 'Sent too fast after loading the page';
        }
        if ($age > 86400 / 2) {
            return 'Form older than two days';
        }

        if (config('unicrop.require_js_proof', true) && ! hash_equals(self::jsProof($token), (string) $request->input('_js'))) {
            return 'JavaScript check missing (bot or script)';
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOT_AGENTS, $agent)) {
            return 'Automated client: '.mb_substr($agent ?: 'no browser name', 0, 60);
        }

        $fields = collect($request->only(['name', 'company', 'phone', 'email', 'city', 'state', 'message', 'quantity', 'contact', 'preferred_time']))
            ->filter(fn ($v) => is_string($v));
        foreach (['name', 'company', 'city', 'state', 'phone', 'quantity'] as $short) {
            if (preg_match('#https?://|www\.|<[a-z/!]|\[url|\.(ru|xyz|top|click|biz)\b#i', (string) $fields->get($short))) {
                return "Link or code in the {$short} field";
            }
        }
        $message = (string) $fields->get('message');
        if (preg_match('#<\s*(script|iframe|object|embed|svg|img|a)\b|javascript:|\bon[a-z]+\s*=|\[url=#i', $message)) {
            return 'Code or HTML in the message';
        }
        if (preg_match_all('#https?://|www\.#i', $message) > 2) {
            return 'Too many links in the message';
        }
        if (preg_match('/\b(viagra|cialis|casino|crypto ?currency|bitcoin|forex|seo services?|backlinks?|guest post|porn|loan offer)\b/i', $message)) {
            return 'Spam words in the message';
        }

        $ipHash = self::ipHash($request);
        if ($ipHash) {
            $today = rescue(fn () => Lead::where('ip_hash', $ipHash)->where('created_at', '>=', now()->subDay())->count(), 0, report: false);
            if ($today >= self::DAILY_LIMIT) {
                return 'More than '.self::DAILY_LIMIT.' forms from one address today';
            }
            if ($message !== '' && rescue(fn () => Lead::where('ip_hash', $ipHash)->where('message', $message)->where('created_at', '>=', now()->subMinutes(10))->exists(), false, report: false)) {
                return 'Same message sent again';
            }
        }

        return null;
    }

    /**
     * Cloudflare Turnstile, when its keys are set in Settings → Security. Throws a validation error when the check fails.
     */
    public static function verifyHuman(Request $request): void
    {
        $settings = app(Settings::class);
        $secret = $settings->get('turnstile_secret_key');
        if (! $secret || ! $settings->get('turnstile_site_key')) {
            return;
        }

        $ok = rescue(fn () => (bool) Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => (string) $request->input('cf-turnstile-response'),
            'remoteip' => $request->ip(),
        ])->json('success'), null, report: false);

        // If Cloudflare can't be reached, don't lose real enquiries: fall back to the other checks.
        if (! $ok) {
            throw ValidationException::withMessages(['form' => 'Please tick "I am human" and send again.']);
        }
    }

    public static function ipHash(Request $request): ?string
    {
        return $request->ip() ? hash('sha256', $request->ip().config('app.key')) : null;
    }
}
