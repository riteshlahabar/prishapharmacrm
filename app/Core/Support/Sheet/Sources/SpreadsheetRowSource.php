<?php

namespace App\Core\Support\Sheet\Sources;

use App\Core\Support\Sheet\Contracts\RowSource;
use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetFormatException;
use Generator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * An .xlsx or .xls read through PhpSpreadsheet's row iterator.
 *
 * `setReadDataOnly` skips the styling, which is the bulk of a workbook's
 * parse cost and none of an import's business. Only the **first** sheet is
 * read: an import is one table, and silently appending a second sheet of
 * notes would import whatever an admin left there.
 *
 * A cell's **formatted** value is taken, so a date typed as a date arrives as
 * the dd-mm-yyyy text the panel expects rather than Excel's serial number.
 */
final class SpreadsheetRowSource implements RowSource
{
    private ?Spreadsheet $book = null;

    public function __construct(string $path, SheetFormat $format)
    {
        try {
            $reader = IOFactory::createReader($format->phpSpreadsheetType());
            $reader->setReadDataOnly(true);
            $this->book = $reader->load($path);
        } catch (Throwable $e) {
            throw new SheetFormatException(
                'That file could not be opened as a '.$format->label().' workbook. '
                .'Please check the format and upload it again.',
                previous: $e,
            );
        }
    }

    public function rows(): Generator
    {
        $sheet = $this->book?->getSheet(0);

        if ($sheet === null) {
            return;
        }

        foreach ($sheet->getRowIterator() as $row) {
            $cells = [];
            $iterator = $row->getCellIterator();
            // Gaps matter: a blank middle column must still occupy its
            // position, or every heading after it maps to the wrong field.
            $iterator->setIterateOnlyExistingCells(false);

            foreach ($iterator as $cell) {
                $value = $cell->getFormattedValue();
                $cells[] = $value === '' ? null : (string) $value;
            }

            yield $cells;
        }

        $this->close();
    }

    public function close(): void
    {
        $this->book?->disconnectWorksheets();
        $this->book = null;
    }
}
