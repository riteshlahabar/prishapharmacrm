<?php

namespace App\Modules\Persons\Services\Contracts;

use App\Core\Support\Sheet\SheetFormat;
use App\Modules\Users\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * The client book as a downloadable file.
 *
 * Separate from PersonServiceInterface rather than another method on it
 * (ISP): the panel's CRUD screens have no business depending on how an export
 * is written, and the export has no business depending on how a client is
 * created.
 */
interface ClientSheetExporterInterface
{
    /**
     * The clients this viewer may see, filtered as the list is, as a .csv,
     * .xlsx or .xls download.
     *
     * @param  array<string, mixed>  $filters  the list's own filter array
     */
    public function download(User $viewer, array $filters, SheetFormat $format): Response;

    /** An empty file with the heading row and one example — the template. */
    public function template(SheetFormat $format): Response;
}
