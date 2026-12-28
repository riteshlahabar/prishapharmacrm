<?php

namespace App\Modules\Visits\Repositories\Contracts;

use App\Core\Contracts\RepositoryInterface;
use App\Modules\Visits\Models\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Persistence for visits.
 */
interface VisitRepositoryInterface extends RepositoryInterface
{
    public function paginateWithRelations(int $perPage = 20, array $filters = []): LengthAwarePaginator;

    /**
     * Totals for the report header, plus a breakdown by purpose and
     * `sales_amount` — boxes × quoted cost over every product line in range.
     */
    public function summary(array $filters): array;

    /** Visits per day, `YYYY-MM-DD => count`, days with rows only. */
    public function trend(array $filters): array;

    /** Busiest reps first, `mr name => count`. */
    public function countsByMr(array $filters, int $limit = 10): array;

    /**
     * Per-rep visit figures for the range, `mr_id => {visits, persons,
     * geotagged, active_days}`.
     *
     * @return array<int, array{visits: int, persons: int, geotagged: int, active_days: int}>
     */
    public function perMrSummary(array $filters): array;

    /**
     * Sale per rep, `mr_id => amount` — the `sales_amount` of `summary()`,
     * split by who made the visit. A rep who sold nothing is absent.
     *
     * @return array<int, float>
     */
    public function salesByMr(array $filters): array;

    /**
     * Every matching visit in the order it was made, relations loaded, with
     * no page size.
     *
     * @return Collection<int, Visit>
     */
    public function inTimeOrder(array $filters): Collection;

    /**
     * Matching visits per client, `person_id => count`, for these clients.
     *
     * @param  array<int, int>  $personIds
     * @return array<int, int>
     */
    public function countsByPerson(array $personIds, array $filters): array;

    /**
     * Visits per region, `region_id => count`, via the visited person.
     *
     * @return array<int, int>
     */
    public function countsByRegion(array $filters): array;

    /**
     * Newest visit per person, keyed by `person_id`.
     *
     * @param  array<int, int>  $personIds
     * @return Collection<int, Visit>
     */
    public function lastVisitPerPerson(array $personIds): Collection;

    /**
     * Geotagged visits with no address looked up yet, newest first.
     *
     * @return Collection<int, Visit>
     */
    public function awaitingAddress(int $limit = 50): Collection;
}
