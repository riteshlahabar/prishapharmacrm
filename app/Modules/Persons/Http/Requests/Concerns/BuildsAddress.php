<?php

namespace App\Modules\Persons\Http\Requests\Concerns;

/**
 * The standard address — `address`, `area`, `landmark`, `city`, `state`,
 * `pincode` — shared by the panel's request and the two app ones.
 *
 * A trait rather than a base class: the three requests differ in what they
 * *forbid*, not in what an address is, and they already sit side by side with
 * no common parent. Adding a seventh line (a country, say) is then one edit
 * here instead of three that have to agree.
 */
trait BuildsAddress
{
    /** The six keys, in postal order. Nothing else may rely on that order. */
    public const ADDRESS_FIELDS = ['address', 'area', 'landmark', 'city', 'state', 'pincode'];

    /**
     * Every line is optional: a client may be on record with a name and a
     * mobile only, and a `required` pincode would make the rows converted
     * from `customers` unsaveable (docs/schema.md).
     *
     * `pincode` is `digits:6` — the Indian postal code, validated as text so
     * a leading zero survives.
     *
     * @param  bool  $partial  prefix each rule with `sometimes`, for a PATCH
     *                         where an absent key means "leave it alone"
     * @return array<string, array<int, string>>
     */
    protected function addressRules(bool $partial = false): array
    {
        $prefix = $partial ? ['sometimes'] : [];

        return [
            'address' => [...$prefix, 'nullable', 'string', 'max:1000'],
            'area' => [...$prefix, 'nullable', 'string', 'max:150'],
            'landmark' => [...$prefix, 'nullable', 'string', 'max:150'],
            'city' => [...$prefix, 'nullable', 'string', 'max:120'],
            'state' => [...$prefix, 'nullable', 'string', 'max:100'],
            'pincode' => [...$prefix, 'nullable', 'string', 'digits:6'],
        ];
    }

    /** @return array<string, string> */
    protected function addressMessages(): array
    {
        return ['pincode.digits' => 'The pincode must be exactly 6 digits.'];
    }

    /**
     * The six columns, trimmed, an empty line stored as null — the whole
     * address, for a write that states all of it.
     *
     * @return array<string, string|null>
     */
    protected function addressPayload(): array
    {
        $address = [];

        foreach (self::ADDRESS_FIELDS as $key) {
            $address[$key] = $this->filled($key) ? $this->string($key)->trim()->value() : null;
        }

        return $address;
    }
}
