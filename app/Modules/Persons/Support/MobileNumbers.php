<?php

namespace App\Modules\Persons\Support;

/**
 * What a client's mobile number may look like, and how many there may be.
 * One place, so the forms, the API and the import cannot disagree.
 */
final class MobileNumbers
{
    /** The primary plus the extras. */
    public const MAX_TOTAL = 5;

    public const MAX_OTHERS = self::MAX_TOTAL - 1;

    /** Digits, spaces, `+` and `-`; the rule every number is held to. */
    public const FORMAT = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]{7,20}$/'];

    /**
     * The form two spellings of one number share: "98765 43210" and
     * "98765-43210" are the same number. Nothing else is folded, so a number
     * with a country code stays different from one without.
     */
    public static function key(string $mobile): string
    {
        return str_replace([' ', '-'], '', $mobile);
    }

    /**
     * The indexes of numbers that repeat an earlier one; blanks never do.
     *
     * @param  array<int|string, mixed>  $mobiles
     * @return list<int|string>
     */
    public static function repeated(array $mobiles): array
    {
        $seen = [];
        $repeated = [];

        foreach ($mobiles as $index => $mobile) {
            $key = is_string($mobile) ? self::key($mobile) : '';

            if ($key === '') {
                continue;
            }

            if (isset($seen[$key])) {
                $repeated[] = $index;
            }

            $seen[$key] = true;
        }

        return $repeated;
    }
}
