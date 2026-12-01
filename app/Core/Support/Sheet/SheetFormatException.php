<?php

namespace App\Core\Support\Sheet;

use RuntimeException;

/**
 * The file itself is unusable — unreadable, empty, not the workbook it claims
 * to be, or missing the columns the import cannot work without.
 *
 * Distinct from a row that failed validation: this one stops the import, and
 * the importer reports it as the single reason nothing was read.
 */
class SheetFormatException extends RuntimeException
{
    /** @param  array<int, string>  $labels */
    public static function missingColumns(array $labels): self
    {
        return new self('The file is missing the required column(s): '.implode(', ', $labels).'.');
    }

    public static function tooManyRows(int $max): self
    {
        return new self("A file may carry at most {$max} rows. Please split it and import the parts.");
    }
}
