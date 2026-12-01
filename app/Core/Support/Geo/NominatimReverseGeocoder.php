<?php

namespace App\Core\Support\Geo;

use App\Core\Support\Geo\Contracts\ReverseGeocoderInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * OpenStreetMap's Nominatim, over plain HTTP.
 *
 * OSM rather than Google for the same reason the panel's map frame is OSM
 * (Visit::mapEmbedUrl): **no API key, no billing account, nothing secret in
 * the config**. The trade is accuracy — on a small-town lane OSM often knows
 * the road and the area but not the shop — and a usage policy we have to
 * keep to: one request a second, a User-Agent that identifies us, and
 * results cached rather than asked for twice.
 *
 * Caching is why this class is the one doing the HTTP: the same shopfront
 * gets visited every month, and a cache key rounded to five decimals (~1 m)
 * answers the second visit without leaving the server.
 */
class NominatimReverseGeocoder implements ReverseGeocoderInterface
{
    /** Nominatim's policy ceiling: one request per second, absolute. */
    private const MIN_INTERVAL_MICROSECONDS = 1_100_000;

    private const THROTTLE_KEY = 'geo:nominatim:last-call';

    public function __construct(
        private readonly string $endpoint,
        private readonly string $userAgent,
        private readonly int $timeout = 8,
        private readonly int $cacheDays = 90,
        private readonly bool $enabled = true,
    ) {}

    public function lookup(float $latitude, float $longitude): ?string
    {
        if (! $this->enabled) {
            return null;
        }

        // Five decimals is about a metre — fine enough that two readings of
        // the same doorway share an answer, coarse enough to actually hit.
        $key = sprintf('geo:addr:%.5f,%.5f', $latitude, $longitude);

        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached === '' ? null : $cached;
        }

        $address = $this->fetch($latitude, $longitude);

        // A miss is cached too, briefly: an unmapped field would otherwise
        // be asked about on every page view. '' marks "asked, nothing there".
        Cache::put(
            $key,
            $address ?? '',
            now()->addDays($address === null ? 1 : $this->cacheDays),
        );

        return $address;
    }

    /**
     * One call to Nominatim. Every failure — timeout, 429, malformed body,
     * DNS — comes back as null and a log line, because the caller's job is
     * to save a visit, not to care why a map server sulked.
     */
    private function fetch(float $latitude, float $longitude): ?string
    {
        $this->throttle();

        try {
            $response = Http::timeout($this->timeout)
                // Nominatim blocks anonymous traffic. Identifying ourselves
                // is the price of a keyless service.
                ->withHeaders(['User-Agent' => $this->userAgent])
                ->acceptJson()
                ->get($this->endpoint, [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    // 18 is building level; anything finer is noise on a
                    // phone's ±30 m reading.
                    'zoom' => 18,
                    'addressdetails' => 1,
                    // Indian place names in English, not Devanagari — the
                    // panel and the reports are in English throughout.
                    'accept-language' => 'en',
                ]);

            if (! $response->successful()) {
                Log::warning('Nominatim refused a reverse lookup', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            return AddressFormatter::fromNominatim($response->json() ?? []);
        } catch (Throwable $e) {
            Log::warning('Nominatim was unreachable', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Holds the process back until a second has passed since the last call.
     *
     * A backfill of three hundred visits would otherwise be banned within
     * seconds. The clock lives in the cache, so two PHP workers resolving
     * addresses at once still share one budget.
     */
    private function throttle(): void
    {
        $last = (int) Cache::get(self::THROTTLE_KEY, 0);
        $now = (int) (microtime(true) * 1_000_000);
        $waited = $now - $last;

        if ($last > 0 && $waited < self::MIN_INTERVAL_MICROSECONDS) {
            usleep(self::MIN_INTERVAL_MICROSECONDS - $waited);
        }

        Cache::put(self::THROTTLE_KEY, (int) (microtime(true) * 1_000_000), 60);
    }
}
