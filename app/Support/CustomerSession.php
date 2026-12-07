<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Customer sign-in without a password (requirements 8, 14).
 *
 * Any form submission signs the customer in on this browser ("identified"):
 * the Account button appears, the lead banner hides and the journey is tracked.
 *
 * Opening the dashboard needs a *verified* sign-in, because anyone could type
 * someone else's mobile number or email (requirements 19.3):
 *  - a customer created from this browser is verified here straight away;
 *  - a returning contact typed on a new browser gets a one-time code by email
 *    (or a sign-in link from the sales team) before seeing any personal data.
 *
 * A remember-me cookie (1 year, encrypted, rotated token) keeps returning
 * visitors recognised. Tracked links (16.4) only identify for tracking and never
 * set this cookie.
 */
class CustomerSession
{
    public const COOKIE = 'ub_cust';

    /** Plain flag the lead banner script also reads: this browser already gave contact details. */
    public const CONTACT_COOKIE = 'ub_contact';

    private const MINUTES = 60 * 24 * 365;

    public static function current(Request $request): ?Customer
    {
        if ($request->attributes->has('customer')) {
            return $request->attributes->get('customer');
        }

        $customer = null;
        if (! $request->hasSession()) {
            return null;
        }

        if ($id = $request->session()->get('customer_id')) {
            $customer = Customer::find($id);
        }

        if (! $customer && ($raw = (string) $request->cookie(self::COOKIE)) && str_contains($raw, '|')) {
            [$id, $token, $verified] = array_pad(explode('|', $raw, 3), 3, '0');
            $candidate = ctype_digit($id) ? Customer::find((int) $id) : null;
            if ($candidate && $candidate->remember_token && hash_equals($candidate->remember_token, hash('sha256', $token))) {
                $customer = $candidate;
                $request->session()->put('customer_id', $customer->id);
                $request->session()->put('customer_verified', $verified === '1');
            }
        }

        $request->attributes->set('customer', $customer);

        return $customer;
    }

    public static function verified(Request $request): bool
    {
        $customer = self::current($request);

        return $customer && $request->session()->get('customer_verified') === true;
    }

    /** Signs the customer in on this browser (every form does this). */
    public static function identify(Request $request, Customer $customer, bool $verified = false): void
    {
        if (! $request->hasSession()) {
            return;
        }

        // Keep an existing verified sign-in of the same customer.
        $verified = $verified || ($request->session()->get('customer_id') === $customer->id && $request->session()->get('customer_verified') === true);

        $request->session()->put('customer_id', $customer->id);
        $request->session()->put('customer_verified', $verified);
        if ($verified && ! $customer->verified_at) {
            $customer->forceFill(['verified_at' => now()])->save();
        }

        $token = Str::random(40);
        $customer->forceFill(['remember_token' => hash('sha256', $token), 'last_seen_at' => now()])->save();
        Cookie::queue(Cookie::make(self::COOKIE, $customer->id.'|'.$token.'|'.($verified ? '1' : '0'), self::MINUTES, null, null, null, true, false, 'lax'));
        self::markContactGiven();

        $request->attributes->set('customer', $customer);
    }

    public static function markContactGiven(): void
    {
        Cookie::queue(Cookie::make(self::CONTACT_COOKIE, '1', self::MINUTES, null, null, null, false, false, 'lax'));
    }

    public static function logout(Request $request): void
    {
        if ($customer = self::current($request)) {
            $customer->forceFill(['remember_token' => null])->save();
        }
        $request->session()->forget(['customer_id', 'customer_verified', 'customer_otp']);
        $request->attributes->set('customer', null);
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** True when this browser gave contact details (banner hides everywhere). */
    public static function contactGiven(Request $request): bool
    {
        return $request->cookie(self::CONTACT_COOKIE) === '1' || self::current($request) !== null;
    }
}
