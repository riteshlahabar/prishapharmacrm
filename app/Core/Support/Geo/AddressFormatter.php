<?php

namespace App\Core\Support\Geo;

/**
 * Nominatim's reply, reduced to one readable Indian address line.
 *
 * Its own `display_name` is accurate but unreadable on a report — it carries
 * the district, the division, the country and sometimes a plus-code, so a
 * Mumbai shopfront arrives as nine comma-separated parts. This picks the
 * parts a person actually reads out when giving directions, in that order,
 * and drops repeats (Nominatim often puts the same name in `city` and in
 * `state_district`).
 *
 * Separate from the geocoder on purpose (SRP): shaping an address is not
 * fetching one, and a swap to Google later reuses this test-covered logic
 * only if it never knew which server it came from.
 */
class AddressFormatter
{
    /**
     * The parts we keep, in reading order — doorway outwards. Nominatim
     * fills only some of them on any given point, which is fine: the line
     * is built from whatever came back.
     */
    private const PARTS = [
        'amenity', 'shop', 'building', 'house_number', 'road',
        'neighbourhood', 'suburb', 'village', 'town', 'city',
        'state', 'postcode',
    ];

    /**
     * @param  array<string, mixed>  $payload  The decoded jsonv2 body.
     */
    public static function fromNominatim(array $payload): ?string
    {
        $address = is_array($payload['address'] ?? null) ? $payload['address'] : [];

        $line = self::join($address);

        if ($line !== null) {
            return $line;
        }

        // Nothing structured came back, but something did. Better the long
        // display_name than a visit that reads "address not found".
        $fallback = trim((string) ($payload['display_name'] ?? ''));

        return $fallback === '' ? null : self::trimToLength($fallback);
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private static function join(array $address): ?string
    {
        $parts = [];

        foreach (self::PARTS as $key) {
            $value = trim((string) ($address[$key] ?? ''));

            // Case-insensitive de-dupe: `city` and `state_district` are
            // routinely the same word, and "Mumbai, Mumbai" reads as a bug.
            if ($value !== '' && ! in_array(mb_strtolower($value), array_map('mb_strtolower', $parts), true)) {
                $parts[] = $value;
            }
        }

        // A lone postcode, or a lone state, is not an address — it would
        // read as if the lookup worked when it did not.
        return count($parts) < 2 ? null : self::trimToLength(implode(', ', $parts));
    }

    /** The column is 255; a truncated address beats a failed insert. */
    private static function trimToLength(string $line, int $limit = 255): string
    {
        return mb_strlen($line) <= $limit
            ? $line
            : rtrim(mb_substr($line, 0, $limit - 1), ' ,').'…';
    }
}
