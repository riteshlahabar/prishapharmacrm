<?php

namespace App\Core\Support\Sheet\Contracts;

use Generator;

/**
 * A file that can hand out its rows, one at a time, as flat arrays of cells
 * in column order — a CSV through `fgetcsv`, a workbook through
 * PhpSpreadsheet's row iterator.
 *
 * The seam between "which format is this" and "what do the columns mean":
 * SheetReader does the heading mapping once and depends only on this (DIP),
 * so a fourth format is a new implementation and nothing else (OCP).
 */
interface RowSource
{
    /** @return Generator<int, array<int, string|null>> */
    public function rows(): Generator;

    public function close(): void;
}
