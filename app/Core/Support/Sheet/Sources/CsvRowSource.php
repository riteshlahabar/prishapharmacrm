<?php

namespace App\Core\Support\Sheet\Sources;

use App\Core\Support\Sheet\Contracts\RowSource;
use App\Core\Support\Sheet\SheetFormatException;
use Generator;

/**
 * A .csv read through `fgetcsv` — streamed, so a 5,000-row import holds one
 * row in memory.
 */
final class CsvRowSource implements RowSource
{
    private mixed $handle;

    public function __construct(string $path)
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new SheetFormatException('The uploaded file could not be read. Please upload it again.');
        }

        $this->handle = $handle;
    }

    public function rows(): Generator
    {
        while (($cells = fgetcsv($this->handle)) !== false) {
            // fgetcsv yields [null] for a blank line, and a trailing newline
            // at the end of a file is normal rather than a row of errors.
            if ($cells === [null]) {
                continue;
            }

            yield array_map(fn ($cell) => $cell === null ? null : (string) $cell, $cells);
        }

        $this->close();
    }

    public function close(): void
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }
}
