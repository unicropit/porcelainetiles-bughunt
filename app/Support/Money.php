<?php

namespace App\Support;

class Money
{
    /**
     * Indian digit grouping: 12,34,567.50
     */
    public static function inr(float|int|string|null $amount, bool $symbol = true): string
    {
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        [$whole, $fraction] = explode('.', number_format(abs($amount), 2, '.', ''));

        $last3 = substr($whole, -3);
        $rest = substr($whole, 0, -3);
        $grouped = $rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3 : $last3;

        return ($negative ? '-' : '').($symbol ? '₹' : '').$grouped.'.'.$fraction;
    }
}
