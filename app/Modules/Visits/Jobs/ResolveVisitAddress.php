<?php

namespace App\Modules\Visits\Jobs;

use App\Modules\Visits\Repositories\Contracts\VisitRepositoryInterface;
use App\Modules\Visits\Services\Contracts\VisitAddressResolverInterface;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Looks up one visit's address out of the request's way.
 *
 * Deliberately **not** a queued job. This project runs no queue worker
 * (`QUEUE_CONNECTION=database` with nothing consuming it), so a ShouldQueue
 * job would sit in the jobs table forever and the address would never
 * appear. Dispatched with `->afterResponse()` instead: PHP finishes
 * answering the MR's phone first, then spends its second on OpenStreetMap.
 *
 * Carries the id, not the model: by the time this runs the visit has been
 * written, and a stale copy of the row would be the thing we save back.
 */
class ResolveVisitAddress
{
    use Dispatchable;

    public function __construct(private readonly int $visitId) {}

    public function handle(
        VisitRepositoryInterface $visits,
        VisitAddressResolverInterface $resolver,
    ): void {
        $visit = $visits->find($this->visitId);

        // Deleted between the response and now. Nothing to put an address on.
        if ($visit === null) {
            return;
        }

        $resolver->resolve($visit);
    }
}
