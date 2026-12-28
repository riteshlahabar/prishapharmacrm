<?php

namespace App\Modules\Reports\Services\Contracts;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/** The 30 Days No Visit report as a .csv, .xlsx or .xls download. */
interface NoVisitExporterInterface
{
    /** Every row, not only the page on screen. */
    public function download(User $viewer, string $sort, SheetFormat $format): Response;
}
