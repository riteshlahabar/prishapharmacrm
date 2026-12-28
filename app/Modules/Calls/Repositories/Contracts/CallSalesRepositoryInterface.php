<?php

namespace App\Modules\Calls\Repositories\Contracts;

/**
 * What calls sold, per caller. Apart from CallLogRepositoryInterface so a
 * consumer of the figures does not depend on the whole call log.
 */
interface CallSalesRepositoryInterface
{
    /**
     * `telecaller_id => amount` — the `sales_amount` of the call summary,
     * split by who made the call. One who sold nothing is absent.
     *
     * @return array<int, float>
     */
    public function byTelecaller(array $filters): array;
}
