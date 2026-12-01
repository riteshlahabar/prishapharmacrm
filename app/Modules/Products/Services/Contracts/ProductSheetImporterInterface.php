<?php

namespace App\Modules\Products\Services\Contracts;

use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\SheetFormat;

/**
 * Products from an uploaded spreadsheet.
 *
 * One method to do the work: a controller hands over a path and a format and
 * gets back what happened, row by row. The column vocabulary, the per-field
 * rules and the upsert by name belong to the implementation
 * (`ProductSheetImporter`, on `Core\Support\Sheet\RowImporter`).
 */
interface ProductSheetImporterInterface
{
    public function import(string $path, SheetFormat $format): ImportReport;

    /**
     * The columns a file may carry, `key => label` — what the import screen
     * lists so an admin can build a file without the template.
     *
     * @return array<string, string>
     */
    public function columns(): array;

    /**
     * The compulsory ones, starred on screen and in the template.
     *
     * @return array<int, string>
     */
    public function requiredColumns(): array;
}
