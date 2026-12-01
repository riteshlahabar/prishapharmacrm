<?php

namespace App\Modules\Products\Services\Contracts;

use App\Core\Support\Sheet\SheetFormat;
use Symfony\Component\HttpFoundation\Response;

/**
 * The product catalogue as a downloadable file.
 *
 * Separate from ProductServiceInterface rather than another method on it
 * (ISP): Visits and Calls depend on that contract to price a line, and they
 * have no business depending on how an export is written.
 */
interface ProductSheetExporterInterface
{
    /**
     * The catalogue, filtered as the list is, as a .csv, .xlsx or .xls.
     *
     * @param  array<string, mixed>  $filters  the list's own filter array
     */
    public function download(array $filters, SheetFormat $format): Response;

    /** An empty file with the heading row and one example — the template. */
    public function template(SheetFormat $format): Response;
}
