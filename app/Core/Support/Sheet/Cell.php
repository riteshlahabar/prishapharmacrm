<?php

namespace App\Core\Support\Sheet;

/**
 * How one value becomes one cell, for every format.
 *
 * Shared so a row cannot read differently in the .csv and the .xlsx: `null`
 * becomes an em dash rather than an empty cell, so "no data" and "zero" stay
 * distinguishable (SheetReader reads it back as null again), and a leading
 * `=`, `+`, `-` or `@` is prefixed with a quote — Excel executes those as
 * formulas, which is how a client's name becomes a spreadsheet injection.
 */
final class Cell
{
    public static function text(mixed $value): string
    {
        $text = match (true) {
            $value === null => '—',
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => implode(' ', $value),
            default => (string) $value,
        };

        return self::guard($text);
    }

    /**
     * The same value for a spreadsheet cell, where a number may stay a
     * number so Excel can total a column. A pincode or a mobile stays text:
     * both have leading zeros or a `+` to lose.
     */
    public static function value(mixed $value): string|int|float
    {
        return match (true) {
            is_int($value), is_float($value) => $value,
            default => self::text($value),
        };
    }

    private static function guard(string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }
}
