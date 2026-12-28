<?php

namespace App\Modules\Persons\Services;

use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Services\Contracts\PersonBulkAssignerInterface;
use Illuminate\Support\Facades\DB;

class PersonBulkAssigner implements PersonBulkAssignerInterface
{
    public function __construct(private readonly PersonRepositoryInterface $persons) {}

    public function assign(array $ids, ?int $mrId, ?int $telecallerId): int
    {
        // Only the chosen side is ever written: a blank must not become NULL.
        $assignees = array_filter([
            'assigned_mr_id' => $mrId,
            'assigned_telecaller_id' => $telecallerId,
        ], fn (?int $id) => $id !== null);

        if ($ids === [] || $assignees === []) {
            return 0;
        }

        return DB::transaction(fn () => $this->persons->updateMany($ids, $assignees));
    }
}
