<?php

namespace App\Modules\Calls\Repositories\Contracts;

/**
 * How many calls each client has had. Apart from CallLogRepositoryInterface
 * for the same reason as CallSalesRepositoryInterface.
 */
interface CallCountRepositoryInterface
{
    /**
     * Matching calls per client, `person_id => count`, for these clients.
     *
     * @param  array<int, int>  $personIds
     * @return array<int, int>
     */
    public function byPerson(array $personIds, array $filters): array;
}
