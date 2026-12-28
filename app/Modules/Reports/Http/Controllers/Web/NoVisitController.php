<?php

namespace App\Modules\Reports\Http\Controllers\Web;

use App\Core\Http\PerPage;
use App\Http\Controllers\Controller;
use App\Modules\Reports\Http\Requests\NoVisitRequest;
use App\Modules\Reports\Services\Contracts\NoVisitExporterInterface;
use App\Modules\Reports\Services\Contracts\NoVisitServiceInterface;
use App\Modules\Reports\Support\ReportDefinition;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Clients no MR has visited and no telecaller has called in 30 days. */
class NoVisitController extends Controller
{
    public function __construct(
        private readonly NoVisitServiceInterface $clients,
        private readonly NoVisitExporterInterface $exporter,
    ) {}

    public function show(NoVisitRequest $request): View
    {
        return view('reports::no-visit', [
            'definition' => ReportDefinition::find('30-days-no-visit'),
            'sort' => $request->sortKey(),
            'rows' => $this->clients->page($request->user(), $request->sortKey(), PerPage::DEFAULT),
        ]);
    }

    public function export(NoVisitRequest $request): Response
    {
        return $this->exporter->download($request->user(), $request->sortKey(), $request->sheetFormat());
    }
}
