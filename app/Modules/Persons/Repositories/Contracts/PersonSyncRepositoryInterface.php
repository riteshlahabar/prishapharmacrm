<?php

namespace App\Modules\Persons\Repositories\Contracts;

use Illuminate\Support\Collection;

/**
 * What one rep's client list is made of, read as plain rows.
 *
 * Its own contract rather than two more methods on PersonRepositoryInterface:
 * the only reader is the sync-state check, which runs every few seconds per
 * phone and wants no models, no relations and no paging.
 *
 * `$assigneeColumn` is `assigned_mr_id` or `assigned_telecaller_id`, chosen
 * in code from the caller's role and never taken from a request.
 */
interface PersonSyncRepositoryInterface
{
    /** @return Collection<int, \stdClass> Active clients with their label and assignee names. */
    public function clientRows(string $assigneeColumn, int $userId): Collection;

    /** @return Collection<int, \stdClass> `person_id` and `mobile`, in the order shown. */
    public function extraNumbers(string $assigneeColumn, int $userId): Collection;
}
