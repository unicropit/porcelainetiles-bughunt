<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Single-entry identity (requirements 8): one field that holds a mobile number
 * (with the country chosen in the flag selector) or an email address.
 */
class ContactIdentity
{
    /** Throw-away mailbox services (requirements 19.1). */
    private const DISPOSABLE = [
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.info', 'sharklasers.com', '10minutemail.com', 'temp-mail.org', 'tempmail.com',
        'tempmail.net', 'yopmail.com', 'yopmail.net', 'trashmail.com', 'getnada.com', 'dispostable.com', 'maildrop.cc', 'throwawaymail.com',
        'fakeinbox.com', 'mintemail.com', 'mohmal.com', 'emailondeck.com', 'moakt.com', 'tempail.com', 'tempr.email', 'discard.email',
        'mailnesia.com', 'spamgourmet.com', 'burnermail.io', 'minuteinbox.com', 'emailfake.com', 'inboxkitten.com', 'tmail.ws',
    ];

    /**
     * @return array{type: 'phone'|'email', phone: ?string, email: ?string, country: ?string}
     *
     * @throws ValidationException
     */
    public static function parse(?string $contact, ?string $country = null, string $field = 'contact'): array
    {
        $contact = trim((string) $contact);

        if ($contact === '') {
            throw ValidationException::withMessages([$field => 'Please enter your mobile number or email.']);
        }

        if (self::looksLikeEmail($contact)) {
            $email = Str::lower($contact);
            if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([$field => 'Please enter a valid email address.']);
            }
            if (in_array(Str::after($email, '@'), self::DISPOSABLE, true)) {
                throw ValidationException::withMessages([$field => 'Please use your regular email address, not a temporary one.']);
            }

            return ['type' => 'email', 'phone' => null, 'email' => $email, 'country' => null];
        }

        return ['type' => 'phone', 'phone' => self::phone($contact, $country, $field), 'email' => null, 'country' => self::countryFor($contact, $country)];
    }

    /** Validates a mobile number for the selected country and returns it as +<dial><number>. */
    public static function phone(string $value, ?string $country = null, string $field = 'phone'): string
    {
        $countries = config('countries');
        $code = strtoupper((string) $country);
        $code = isset($countries[$code]) ? $code : 'IN';
        [$name, $dial, $min, $max] = $countries[$code];

        $digits = preg_replace('/\D+/', '', $value);

        // Typed with the dial code (+91 98…, 0091…, or 91 + 10 digits): strip it.
        if (str_starts_with(trim($value), '+') || str_starts_with($digits, '00')) {
            $digits = ltrim($digits, '0');
            if (str_starts_with($digits, $dial)) {
                $digits = substr($digits, strlen($dial));
            }
        } elseif (strlen($digits) > $max && str_starts_with($digits, $dial)) {
            $digits = substr($digits, strlen($dial));
        }
        // Trunk prefix 0 (e.g. 098…) is not part of the number.
        if (strlen($digits) === $max + 1 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $ok = strlen($digits) >= $min && strlen($digits) <= $max;
        if ($ok && $code === 'IN') {
            $ok = (bool) preg_match('/^[6-9]\d{9}$/', $digits);
        }
        if (! $ok) {
            $length = $min === $max ? $min : "{$min}–{$max}";
            throw ValidationException::withMessages([$field => "Please enter a valid {$name} mobile number ({$length} digits after +{$dial})."]);
        }

        return '+'.$dial.$digits;
    }

    public static function looksLikeEmail(string $value): bool
    {
        return str_contains($value, '@') || (bool) preg_match('/[a-z]/i', $value);
    }

    /** Masks a contact for display to someone who typed it (never reveal stored details). */
    public static function mask(?string $value): string
    {
        $value = (string) $value;
        if (str_contains($value, '@')) {
            [$user, $domain] = explode('@', $value, 2);

            return mb_substr($user, 0, 2).str_repeat('•', max(1, mb_strlen($user) - 2)).'@'.$domain;
        }

        return strlen($value) > 4 ? str_repeat('•', strlen($value) - 4).substr($value, -4) : $value;
    }

    private static function countryFor(string $value, ?string $country): string
    {
        $code = strtoupper((string) $country);

        return isset(config('countries')[$code]) ? $code : 'IN';
    }
}
