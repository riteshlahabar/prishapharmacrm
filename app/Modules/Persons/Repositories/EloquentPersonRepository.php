<?php

namespace App\Modules\Persons\Repositories;

use App\Core\Repositories\EloquentRepository;
use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;

/**
 * Every `persons` query in the application lives here.
 */
class EloquentPersonRepository extends EloquentRepository implements PersonRepositoryInterface
{
    protected function model(): Model
    {
        return new Person;
    }

    public function applyFilters(Builder $query, array $filters): Builder
    {
        if (($search = trim((string) ($filters['search'] ?? ''))) !== '') {
            $like = "%{$search}%";
            // The address is searched by its *named* parts — area, city,
            // state, pincode — and not by the free-text first line or the
            // landmark: those are prose, and matching them turns a search
            // for "Nashik" into every client whose landmark mentions a road
            // of that name. A pincode is the useful one: it is how a rep asks
            // "who else is near this client".
            $query->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhereHas('otherMobiles', fn (Builder $m) => $m->where('mobile', 'like', $like))
                    ->orWhere('email', 'like', $like)
                    ->orWhere('area', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('state', 'like', $like)
                    ->orWhere('pincode', 'like', $like);
            });
        }

        foreach (['type' => 'type', 'pincode' => 'pincode', // 'region_id' => 'region_id' — region retired
            'assigned_mr_id' => 'assigned_mr_id', 'assigned_telecaller_id' => 'assigned_telecaller_id'] as $key => $column) {
            if (! empty($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        if (($status = $filters['status'] ?? null) !== null && $status !== '') {
            $query->where('is_active', $status === 'active');
        }

        if (! empty($filters['idle_since'])) {
            IdleClients::only($query, $filters['idle_since']);
        }

        // "unassigned" is a question the panel asks often enough to be a filter.
        if (! empty($filters['unassigned'])) {
            $query->where(fn (Builder $q) => $q->whereNull('assigned_mr_id')->orWhereNull('assigned_telecaller_id'));
        }

        /*
         * Region scoping for the telecaller side: pass the regions a user
         * covers and they see nothing outside them. An empty array means "no
         * regions assigned", which must show nothing rather than everything.
         *
         * Retired with region — no caller passes `region_scope` any more
         * (PersonService::paginateForUser). The clause is kept here so that
         * un-commenting the callers is enough to bring the clamp back.
         *
         * if (array_key_exists('region_scope', $filters)) {
         *     $scope = (array) $filters['region_scope'];
         *     $scope === [] ? $query->whereRaw('1 = 0') : $query->whereIn('region_id', $scope);
         * }
         */

        return $query;
    }

    public function paginateWithRelations(int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        return $this->applyFilters($this->query(), $filters)
            ->with(['clientType', 'assignedMr', 'assignedTelecaller', 'otherMobiles'])
            ->when(
                ! empty($filters['idle_since']),
                fn (Builder $q) => $this->asIdleList($q, $filters),
                // An import writes many clients in one second: without a tie-breaker
                // they swap between pages, and one is shown twice and another missed.
                fn (Builder $q) => $q->latest()->orderByDesc('id'),
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Every matching row, lazily — the export's query.
     *
     * `lazy()` chunks by primary key behind the scenes, so a 20,000-client
     * export is a few thousand small queries and a constant memory
     * footprint, rather than one result set the size of the table. Ordered by
     * name, not by `latest()`: a file an admin is going to read or re-import
     * wants the client book in the order they think of it.
     */
    public function streamMatching(array $filters = []): LazyCollection
    {
        return $this->applyFilters($this->query(), $filters)
            ->with(['clientType', 'assignedMr', 'assignedTelecaller', 'otherMobiles'])
            ->when(
                ! empty($filters['idle_since']),
                fn (Builder $q) => $this->asIdleList($q, $filters),
                fn (Builder $q) => $q->orderBy('name'),
            )
            ->lazy();
    }

    /** The idle list carries its two dates and is sorted by its own columns. */
    private function asIdleList(Builder $query, array $filters): Builder
    {
        return IdleClients::ordered(IdleClients::withLastDates($query), (string) ($filters['sort'] ?? ''));
    }

    /** Every client's name and numbers, and nothing else: the import's index. */
    public function streamNumbers(): LazyCollection
    {
        return $this->query()
            ->select(['id', 'name', 'mobile'])
            ->with('otherMobiles')
            ->lazyById();
    }

    public function lockWithMobiles(int $id): Person
    {
        /** @var Person */
        return $this->query()->with('otherMobiles')->lockForUpdate()->findOrFail($id);
    }

    public function replaceOtherMobiles(Person $person, array $mobiles): void
    {
        if ($person->otherMobiles()->pluck('mobile')->all() === $mobiles) {
            return;
        }

        $person->otherMobiles()->delete();
        $person->otherMobiles()->createMany(
            array_map(fn (string $mobile) => ['mobile' => $mobile], $mobiles),
        );
        // The numbers are part of the client: whoever asks "what changed
        // since?" by `updated_at` has to see this too.
        $person->touch();
    }

    /** Delete Selected's rows — bound parameters, never interpolated. */
    public function findMany(array $ids): Collection
    {
        /** @var Collection<int, Person> */
        return $this->query()->whereKey($ids)->get();
    }

    /**
     * The builder's `update` also moves `updated_at`. The rows are counted
     * first, and locked, because MySQL reports only the rows whose values
     * changed: a client that already had this MR would go uncounted.
     */
    public function updateMany(array $ids, array $attributes): int
    {
        $found = $this->query()->whereKey($ids)->lockForUpdate()->pluck('id');

        if ($found->isNotEmpty()) {
            $this->query()->whereKey($found->all())->update($attributes);
        }

        return $found->count();
    }

    /** How many rows match, without pulling a page of them. */
    public function countMatching(array $filters): int
    {
        return $this->applyFilters($this->query(), $filters)->count();
    }

    /**
     * Active persons assigned to each rep: `assigned_mr_id => count`.
     *
     * This is the denominator of the MR report's coverage figure — "of the
     * contacts that are this rep's responsibility, how many did they get to".
     * Unassigned persons are left out: they are nobody's coverage gap yet.
     *
     * @return array<int, int>
     */
    public function activeCountsByMr(array $filters = []): array
    {
        return $this->applyFilters($this->query(), $filters)
            ->where('is_active', true)
            ->whereNotNull('assigned_mr_id')
            ->selectRaw('assigned_mr_id, count(*) as total')
            ->groupBy('assigned_mr_id')
            ->pluck('total', 'assigned_mr_id')
            ->map(intval(...))
            ->all();
    }

    public function countsByRegion(array $regionIds): array
    {
        if ($regionIds === []) {
            return [];
        }

        return $this->query()
            ->whereIn('region_id', $regionIds)
            ->groupBy('region_id')
            ->selectRaw('region_id, count(*) as total')
            ->pluck('total', 'region_id')
            ->map(intval(...))
            ->all();
    }
}
