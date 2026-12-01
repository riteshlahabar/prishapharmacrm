<?php

namespace App\Modules\Products\Http\Controllers\Web;

use App\Core\Http\Requests\ImportFileRequest;
use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\SheetFormat;
use App\Http\Controllers\Controller;
use App\Modules\Products\Services\Contracts\ProductSheetExporterInterface;
use App\Modules\Products\Services\Contracts\ProductSheetImporterInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Getting the catalogue in and out of the panel: export, the blank template,
 * and the upload.
 *
 * A controller of its own rather than more methods on ProductController
 * (SRP), and gated on `products.export` / `products.import`, which are
 * separately grantable from create and view.
 */
class ProductSheetController extends Controller
{
    public function __construct(
        private readonly ProductSheetExporterInterface $exporter,
        private readonly ProductSheetImporterInterface $importer,
    ) {}

    /** The list the admin is looking at — its filters included — as a file. */
    public function export(Request $request): Response
    {
        return $this->exporter->download(
            $this->filters($request),
            SheetFormat::fromRequest($request->query('format')),
        );
    }

    /** The heading row and one example, in the format asked for. */
    public function template(Request $request): Response
    {
        return $this->exporter->template(SheetFormat::fromRequest($request->query('format')));
    }

    /** The upload screen: the column reference, and the last run's result. */
    public function form(): View
    {
        $last = session('import_report');

        return view('products::import', [
            'columns' => $this->importer->columns(),
            'required' => $this->importer->requiredColumns(),
            'report' => is_array($last) ? ImportReport::fromArray($last) : null,
        ]);
    }

    /**
     * Read the file and report what happened.
     *
     * Back to the form, not on to the list: the result is a table of per-row
     * messages an admin has to read and act on.
     */
    public function import(ImportFileRequest $request): RedirectResponse
    {
        $report = $this->importer->import($request->uploadedPath(), $request->sheetFormat());

        return redirect()->route('products.import.form')
            ->with('import_report', $report->toArray())
            ->with($report->isFatal() || $report->failedCount() > 0 ? 'error' : 'success', $report->summary());
    }

    /**
     * The index's filter vocabulary, read the same way ProductController
     * reads it — the two must stay identical for the export to be honest.
     *
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'search' => $request->string('search')->trim()->value(),
            'status' => $request->string('status')->value(),
            'in_stock' => $request->boolean('in_stock'),
        ];
    }
}
