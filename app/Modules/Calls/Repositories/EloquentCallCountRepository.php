<?php

namespace App\Modules\Calls\Repositories;

use App\Modules\Calls\Repositories\Contracts\CallCountRepositoryInterface;

/** Borrows the call log's filters, as EloquentCallSalesRepository does. */
class EloquentCallCountRepository implements CallCountRepositoryInterface
{
    public function __construct(private readonly EloquentCallLogRepository $calls) {}

    public function byPerson(array $personIds, array $filters): array
    {
        if ($personIds === []) {
            return [];
        }

        return $this->calls->applyFilters($this->calls->query(), $filters)
            ->whereIn('person_id', $personIds)
            ->groupBy('person_id')
            ->selectRaw('person_id, count(*) as total')
            ->pluck('total', 'person_id')
            ->map(intval(...))
            ->all();
    }
}
