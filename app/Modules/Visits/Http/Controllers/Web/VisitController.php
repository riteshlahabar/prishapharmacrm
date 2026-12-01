<?php

namespace App\Modules\Visits\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Regions\Services\Contracts\RegionServiceInterface;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Repositories\Contracts\UserRepositoryInterface;
use App\Modules\Visits\Enums\VisitPurpose;
use App\Modules\Visits\Services\Contracts\VisitAddressResolverInterface;
use App\Modules\Visits\Services\Contracts\VisitServiceInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin visit report. Visits are filed by the MR app, so the panel only ever
 * reads them — it neither creates nor deletes (see `destroy` below).
 *
 * The list, the summary counters and the detail page all go through the
 * *ForUser methods, so a telecaller with visits.view sees only visits on
 * every visit: region, which used to clamp this, is retired.
 */
class VisitController extends Controller
{
    public function __construct(
        private readonly VisitServiceInterface $visits,
        private readonly RegionServiceInterface $regions,
        private readonly UserRepositoryInterface $users,
        // Only the detail page asks it anything: a lookup per row would make
        // a page of 25 visits wait 25 seconds on OpenStreetMap.
        private readonly VisitAddressResolverInterface $addresses,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'mr_id' => $request->input('mr_id'),
            'person_id' => $request->input('person_id'),
            // 'region_id' => $request->input('region_id'), // region retired
            'purpose' => $request->string('purpose')->value(),
            'search' => $request->string('search')->trim()->value(),
            'without_location' => $request->boolean('without_location'),
        ];

        return view('visits::index', [
            'visits' => $this->visits->paginateForUser($request->user(), $filters, 25),
            'summary' => $this->visits->summaryForUser($request->user(), $filters),
            'filters' => $filters,
            'purposes' => VisitPurpose::cases(),
            'regionOptions' => collect(), // region retired
            'mrOptions' => $this->users->activeOfRole(UserRole::Mr),
        ]);
    }

    public function show(Request $request, int|string $visit): View
    {
        $record = $this->visits->findForUser($request->user(), $visit);

        // Catch-up for visits filed before this feature, and for any whose
        // after-response lookup never ran. One page view, one HTTP call, and
        // only while the address is still unknown — `resolve` is a no-op once
        // it has an answer, including an empty one. Bulk is the console's
        // job: `php artisan visits:backfill-addresses`.
        return view('visits::show', [
            'visit' => $this->addresses->resolve($record),
        ]);
    }

    /*
     * `destroy` retired with the panel's delete buttons (2026-12-01). A
     * filed visit is a record of where a rep stood on a day; correcting one
     * is the rep's own amendment in the app, not the office quietly removing
     * it. The route is commented out too, so the endpoint is gone rather
     * than merely unlinked — restore both together if the office ever needs
     * it back, and the `visits.delete` permission is still seeded for it.
     *
     * public function destroy(Request $request, int|string $visit): RedirectResponse
     * {
     *     $this->visits->delete($this->visits->findForUser($request->user(), $visit)->id);
     *
     *     return redirect()->route('visits.index')->with('success', 'Visit deleted.');
     * }
     */
}
