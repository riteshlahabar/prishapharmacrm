<?php

namespace App\Modules\Calls\Repositories;

use App\Modules\Calls\Repositories\Contracts\CallSalesRepositoryInterface;

/**
 * Boxes × the cost quoted on the call, as `EloquentCallLogRepository::summary`
 * counts it, grouped by caller. It borrows that class's filters, so a period
 * means the same thing in both places.
 */
class EloquentCallSalesRepository implements CallSalesRepositoryInterface
{
    public function __construct(private readonly EloquentCallLogRepository $calls) {}

    public function byTelecaller(array $filters): array
    {
        return $this->calls->applyFilters($this->calls->query(), $filters)
            ->join('call_log_products as clp', 'clp.call_log_id', '=', 'call_logs.id')
            ->groupBy('call_logs.telecaller_id')
            ->selectRaw('call_logs.telecaller_id as telecaller_id, sum(clp.box_qty * clp.unit_cost) as total')
            ->pluck('total', 'telecaller_id')
            ->map(floatval(...))
            ->all();
    }
}
