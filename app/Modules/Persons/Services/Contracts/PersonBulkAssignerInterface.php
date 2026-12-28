<?php

namespace App\Modules\Persons\Services\Contracts;

/**
 * Assign on the client list: many clients to one MR, one telecaller or both.
 *
 * Null means "leave as it is", never "unassign", so choosing only an MR
 * cannot touch anyone's telecaller, and the other way round.
 */
interface PersonBulkAssignerInterface
{
    /**
     * All or nothing. Ids that are no longer on record are skipped.
     *
     * @param  list<int>  $ids
     * @return int How many clients were assigned.
     */
    public function assign(array $ids, ?int $mrId, ?int $telecallerId): int;
}
