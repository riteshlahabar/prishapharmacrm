<?php

namespace App\Modules\Persons\Http\Controllers\Web;

use App\Core\Http\Requests\ImportFileRequest;
use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\SheetFormat;
use App\Http\Controllers\Controller;
use App\Modules\Persons\Services\Contracts\ClientSheetExporterInterface;
use App\Modules\Persons\Services\Contracts\ClientSheetImporterInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Getting the client book in and out of the panel: export, the blank
 * template, and the upload.
 *
 * A controller of its own rather than four more methods on PersonController
 * (SRP): CRUD and bulk porting have nothing in common but the table they
 * touch, and the permissions differ — `persons.export` and `persons.import`
 * are separately grantable.
 *
 * It validates and delegates. The clamp, the column list and the per-row
 * rules all sit behind the two contracts.
 */
class ClientSheetController extends Controller
{
    public function __construct(
        private readonly ClientSheetExporterInterface $exporter,
        private readonly ClientSheetImporterInterface $importer,
    ) {}

    /**
     * The list the admin is looking at, as a file.
     *
     * The filters are read from the query string the index form already
     * builds, so "export" means "export what I filtered" and the file cannot
     * disagree with the screen.
     */
    public function export(Request $request): Response
    {
        return $this->exporter->download(
            $request->user(),
            $this->filters($request),
            SheetFormat::fromRequest($request->query('format')),
        );
    }

    /** The heading row and the sample clients, in the format asked for. */
    public function template(Request $request): Response
    {
        return $this->exporter->template(SheetFormat::fromRequest($request->query('format')));
    }

    /** The upload screen: the column reference, and the last run's result. */
    public function form(): View
    {
        $last = session('import_report');

        return view('persons::import', [
            'columns' => $this->importer->columns(),
            'required' => $this->importer->requiredColumns(),
            'report' => is_array($last) ? ImportReport::fromArray($last) : null,
        ]);
    }

    /**
     * Read the file and report what happened.
     *
     * Back to the form rather than on to the list: the result is a table of
     * per-row messages that an admin has to read and act on, and a redirect
     * to the client list would throw it away. The report travels in the
     * session as a plain array (ImportReport::toArray).
     */
    public function import(ImportFileRequest $request): RedirectResponse
    {
        $report = $this->importer->import($request->uploadedPath(), $request->sheetFormat());

        return redirect()->route('clients.import.form')
            ->with('import_report', $report->toArray())
            ->with($report->isFatal() || $report->failedCount() > 0 ? 'error' : 'success', $report->summary());
    }

    /**
     * The index's filter vocabulary, read the same way PersonController
     * reads it — the two must stay identical for the export to be honest.
     *
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'search' => $request->string('search')->trim()->value(),
            'type' => $request->string('type')->value(),
            'pincode' => $request->string('pincode')->trim()->value(),
            'assigned_mr_id' => $request->input('assigned_mr_id'),
            'assigned_telecaller_id' => $request->input('assigned_telecaller_id'),
            'status' => $request->string('status')->value(),
            'unassigned' => $request->boolean('unassigned'),
        ];
    }
}
