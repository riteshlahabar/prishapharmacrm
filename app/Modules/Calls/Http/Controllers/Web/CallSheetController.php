<?php

namespace App\Modules\Calls\Http\Controllers\Web;

use App\Core\Support\Sheet\SheetFormat;
use App\Http\Controllers\Controller;
use App\Modules\Calls\Services\Contracts\CallSheetExporterInterface;
use App\Modules\Calls\Support\CallFilters;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The call report as a file. One action, gated on `calls.export`.
 *
 * Export only: there is no import for calls, because a call log is the record
 * of a conversation a telecaller actually had.
 *
 * The filters come from CallFilters — the same reader the report screen uses
 * — so "export" means "export what I am looking at", and the clamp to the
 * viewer's own calls happens inside CallLogService where it cannot be
 * forgotten.
 */
class CallSheetController extends Controller
{
    public function __construct(private readonly CallSheetExporterInterface $exporter) {}

    public function export(Request $request): Response
    {
        return $this->exporter->download(
            $request->user(),
            CallFilters::fromRequest($request),
            SheetFormat::fromRequest($request->query('format')),
        );
    }
}
