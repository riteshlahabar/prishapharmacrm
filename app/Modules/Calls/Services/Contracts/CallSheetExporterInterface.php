<?php

namespace App\Modules\Calls\Services\Contracts;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * The call report as a downloadable file.
 *
 * Export only, and a contract of its own rather than another method on
 * CallLogServiceInterface (ISP): the apps depend on that contract to log a
 * call, and they have no business depending on how a file is written.
 */
interface CallSheetExporterInterface
{
    /**
     * The calls this viewer may see, filtered as the report is, as a .csv,
     * .xlsx or .xls download.
     *
     * @param  array<string, mixed>  $filters  the report's own filter array
     */
    public function download(User $viewer, array $filters, SheetFormat $format): Response;
}
