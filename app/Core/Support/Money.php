<?php

namespace App\Core\Support;

/**
 * Rupee amounts, written the way an Indian reader expects them.
 *
 * `number_format` groups in thousands — 1,234,567 — which is wrong on every
 * screen this app has. The Indian convention groups the last three digits and
 * then in twos: 12,34,567. That rule lives here, once, rather than in each
 * Blade that happens to show money.
 *
 * Amounts are whole rupees by default: paise on a dashboard tile is noise,
 * and the stored `unit_cost` already carries them where they matter.
 */
final class Money
{
    private const LAKH = 100000;

    private const CRORE = 10000000;

    /** The full amount, grouped: `₹12,34,567`. */
    public static function format(float|int|string $amount, int $decimals = 0): string
    {
        $value = number_format((float) $amount, $decimals, '.', '');
        $sign = str_starts_with($value, '-') ? '-' : '';
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, null);

        return $sign.'₹'.self::group($whole).($fraction === null ? '' : '.'.$fraction);
    }

    /**
     * The same amount shortened to fit a tile: `₹12.35 L`, `₹1.2 Cr`. Below a
     * lakh there is nothing to shorten, so it falls back to the full form.
     */
    public static function short(float|int|string $amount): string
    {
        $value = (float) $amount;
        $size = abs($value);

        if ($size >= self::CRORE) {
            return '₹'.self::trim($value / self::CRORE).' Cr';
        }

        if ($size >= self::LAKH) {
            return '₹'.self::trim($value / self::LAKH).' L';
        }

        return self::format($value);
    }

    /** Last three digits, then pairs: `1234567` → `12,34,567`. */
    private static function group(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $head = (string) preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($digits, 0, -3));

        return $head.','.substr($digits, -3);
    }

    /** Two decimals at most, and none where they say nothing: 3.40 → `3.4`. */
    private static function trim(float $value): string
    {
        $text = number_format($value, 2, '.', '');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }
}
