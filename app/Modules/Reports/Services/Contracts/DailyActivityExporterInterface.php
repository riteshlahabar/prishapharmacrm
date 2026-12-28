<?php

namespace App\Modules\Reports\Services\Contracts;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/** The daily activity report as a .csv, .xlsx or .xls download. */
interface DailyActivityExporterInterface
{
    /** Everyone's totals for the day — every row, not only the page on screen. */
    public function people(User $viewer, string $date, string $sort, SheetFormat $format): Response;

    /** One person's whole day. Missing (404) for anyone the viewer may not see. */
    public function day(User $viewer, int $userId, string $date, SheetFormat $format): Response;
}
