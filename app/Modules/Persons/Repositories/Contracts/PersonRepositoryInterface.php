<?php

namespace App\Modules\Persons\Repositories\Contracts;

use App\Core\Contracts\RepositoryInterface;
use App\Modules\Persons\Models\Person;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Persistence for persons. `applyFilters` carries the whole filter vocabulary
 * the panel and (from Phase 6) the apps use: type, region, assignee, status,
 * free-text search.
 */
interface PersonRepositoryInterface extends RepositoryInterface
{
    /** Paginate with relations eager-loaded, so a list is a fixed query count. */
    public function paginateWithRelations(int $perPage = 20, array $filters = []): LengthAwarePaginator;

    /**
     * Every matching row, lazily, relations eager-loaded — the same filters
     * as the list, with no page size.
     *
     * For the export, which must not hold the whole client book in memory:
     * the rows are chunked behind the scenes and the writer streams them
     * straight out (`App\Core\Support\Sheet`).
     *
     * @return LazyCollection<int, Person>
     */
    public function streamMatching(array $filters = []): LazyCollection;

    /**
     * One client by mobile, which is unique — how the import decides whether
     * a row is a new client or an update to one already on record.
     */
    public function findByMobile(string $mobile): ?Person;

    /**
     * The persons with these ids; ids not on record are simply absent.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Person>
     */
    public function findMany(array $ids): Collection;

    /** How many persons sit in each of these regions, keyed by region id. */
    /** How many rows match, without pulling a page of them. */
    public function countMatching(array $filters): int;

    /**
     * Active persons assigned to each rep, `assigned_mr_id => count`: the
     * denominator of the MR report's coverage figure.
     *
     * @return array<int, int>
     */
    public function activeCountsByMr(array $filters = []): array;

    public function countsByRegion(array $regionIds): array;
}
