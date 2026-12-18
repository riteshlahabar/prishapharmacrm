<?php

namespace App\Modules\Persons\Services\Contracts;

use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\SheetFormat;

/**
 * Clients from an uploaded spreadsheet.
 *
 * The contract is deliberately one method: a controller hands over a path and
 * a format and gets back what happened, row by row. Everything else — the
 * column vocabulary, the per-field rules, what is a duplicate — belongs to the
 * implementation (`ClientSheetImporter`, on `Core\Support\Sheet\RowImporter`).
 */
interface ClientSheetImporterInterface
{
    public function import(string $path, SheetFormat $format): ImportReport;

    /**
     * The columns a file may carry, `key => label` — what the import screen
     * lists so an admin can build a file without downloading the template.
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
