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
 *
 * `idle_since` (`Y-m-d`) keeps the clients nobody visited or called on or
 * after that day. The list and the stream then also carry `last_visit` and
 * `last_call`, and `sort` may name name, type, mobile, city or either date.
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
     * Every client's id, name and numbers, lazily: what the import compares
     * its rows against, read once per file instead of once per row.
     *
     * @return LazyCollection<int, Person>
     */
    public function streamNumbers(): LazyCollection;

    /** One client with its numbers, locked until the transaction ends. */
    public function lockWithMobiles(int $id): Person;

    /**
     * Make these the client's extra numbers, in this order. Writes nothing
     * when they already are.
     *
     * @param  list<string>  $mobiles
     */
    public function replaceOtherMobiles(Person $person, array $mobiles): void;

    /**
     * The persons with these ids; ids not on record are simply absent.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Person>
     */
    public function findMany(array $ids): Collection;

    /**
     * Write the same attributes on every one of these persons, in one query;
     * ids not on record are skipped. Call it inside a transaction.
     *
     * @param  list<int>  $ids
     * @param  array<string, mixed>  $attributes
     * @return int How many of the ids are on record.
     */
    public function updateMany(array $ids, array $attributes): int;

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
