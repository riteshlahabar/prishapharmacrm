<?php

namespace App\Modules\Visits\Services\Contracts;

use App\Modules\Visits\Models\Visit;

/**
 * Puts an address on a visit that only has coordinates.
 *
 * Its own contract rather than three more methods on VisitServiceInterface
 * (SRP + ISP): filing and amending a visit is one job, deciding when to
 * bother a map server is another, and the panel's detail page depends only
 * on this half.
 */
interface VisitAddressResolverInterface
{
    /**
     * Resolve and store the address for this visit, returning the visit.
     *
     * A no-op — and no HTTP call — when the visit has no coordinates, or
     * already carries an address, or has been asked about before and came
     * back empty. Pass `$force` to ask again anyway, which is what a
     * `--force` backfill does after OSM has improved its coverage.
     */
    public function resolve(Visit $visit, bool $force = false): Visit;

    /**
     * Resolve up to `$limit` older visits that have never been looked up,
     * returning how many ended up with an address.
     *
     * Slow by design: Nominatim allows one request a second, so a hundred
     * visits take roughly two minutes. Run it from the console, never from
     * a web request.
     */
    public function resolvePending(int $limit = 50): int;
}
