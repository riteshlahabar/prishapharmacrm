<?php

namespace App\Modules\Visits\Services;

use App\Core\Support\Geo\Contracts\ReverseGeocoderInterface;
use App\Modules\Visits\Models\Visit;
use App\Modules\Visits\Repositories\Contracts\VisitRepositoryInterface;
use App\Modules\Visits\Services\Contracts\VisitAddressResolverInterface;

/**
 * Coordinates in, address column out.
 *
 * It knows *when* a lookup is worth doing; the geocoder knows *how*, and the
 * repository does the writing. Nothing here knows OpenStreetMap exists.
 */
class VisitAddressResolver implements VisitAddressResolverInterface
{
    public function __construct(
        private readonly VisitRepositoryInterface $visits,
        private readonly ReverseGeocoderInterface $geocoder,
    ) {}

    public function resolve(Visit $visit, bool $force = false): Visit
    {
        if (! $this->worthLooking($visit, $force)) {
            return $visit;
        }

        $address = $this->geocoder->lookup(
            (float) $visit->latitude,
            (float) $visit->longitude,
        );

        // The stamp lands either way. With an address it dates the answer;
        // without one it is the record that we asked and OSM had nothing,
        // which is what stops the next page view asking again.
        //
        // A failed lookup keeps whatever address was already there — a
        // `--force` run against a flaky network must not blank good data.
        return $this->visits->update($visit->id, [
            'location_address' => $address ?? $visit->location_address,
            'location_address_fetched_at' => now(),
        ]);
    }

    public function resolvePending(int $limit = 50): int
    {
        $resolved = 0;

        foreach ($this->visits->awaitingAddress($limit) as $visit) {
            if ($this->resolve($visit)->hasAddress()) {
                $resolved++;
            }
        }

        return $resolved;
    }

    /**
     * Three reasons not to make the call: there is nothing to look up, we
     * already have the answer, or we have asked before. `$force` overrides
     * the last two, never the first.
     */
    private function worthLooking(Visit $visit, bool $force): bool
    {
        if (! $visit->hasLocation()) {
            return false;
        }

        return $force || $visit->needsAddressLookup();
    }
}
