<?php

namespace App\Modules\Reports\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Http\Requests\NoVisitRequest;
use App\Modules\Reports\Services\Contracts\NoVisitExporterInterface;
use App\Modules\Reports\Services\Contracts\NoVisitServiceInterface;
use App\Modules\Reports\Support\ReportDefinition;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Services\Contracts\UserServiceInterface;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Clients no MR has visited and no telecaller has called in 30 days. */
class NoVisitController extends Controller
{
    public function __construct(
        private readonly NoVisitServiceInterface $clients,
        private readonly NoVisitExporterInterface $exporter,
        private readonly UserServiceInterface $users,
    ) {}

    public function show(NoVisitRequest $request): View
    {
        return view('reports::no-visit', [
            'definition' => ReportDefinition::find('30-days-no-visit'),
            'sort' => $request->sortKey(),
            'filters' => $request->filters(),
            'rows' => $this->clients->page(
                $request->user(), $request->filters(), $request->sortKey(), $request->perPage(),
            ),
            'perPageOptions' => NoVisitRequest::PER_PAGE_OPTIONS,
            // Everyone active, as in the client list's own dropdowns.
            'mrOptions' => $this->users->activeOfRole(UserRole::Mr),
            'telecallerOptions' => $this->users->activeOfRole(UserRole::Telecaller),
        ]);
    }

    public function export(NoVisitRequest $request): Response
    {
        return $this->exporter->download(
            $request->user(), $request->filters(), $request->sortKey(), $request->sheetFormat(),
        );
    }
}
