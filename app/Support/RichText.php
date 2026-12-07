<?php

namespace App\Support;

/**
 * Admin-written text fields: plain text gets line breaks, HTML (e.g. imported from the old website) is shown as is.
 */
class RichText
{
    public static function render(?string $text): string
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }

        return preg_match('/<(p|ul|ol|li|h[2-4]|strong|br|table)\b/i', $text) ? $text : '<p>'.nl2br(e($text)).'</p>';
    }
}
