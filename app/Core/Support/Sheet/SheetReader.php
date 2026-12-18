<?php

namespace App\Core\Support\Sheet;

use App\Core\Support\Sheet\Contracts\RowSource;
use App\Core\Support\Sheet\Sources\CsvRowSource;
use App\Core\Support\Sheet\Sources\SpreadsheetRowSource;
use Generator;
use Illuminate\Support\Str;

/**
 * Reads an uploaded .csv, .xlsx or .xls row by row, mapped onto a module's
 * column keys — the one place the application parses an upload.
 *
 * Header-driven rather than position-driven: an admin who re-orders the
 * template's columns, or deletes one they have nothing to put in, still gets
 * a working file. A heading is matched against the column **key** and against
 * its label, both normalised, so `assigned_mr` and "Assigned MR (email)" land
 * on the same field. Unknown headings are ignored, which is what lets a file
 * exported from the panel — it carries an extra "Added On" column — be edited
 * and imported straight back.
 *
 * The row generator is walked by hand (`valid`/`current`/`next`) rather than
 * with `foreach`: the heading has already been taken off the front, and
 * `foreach` would try to rewind a generator that has moved on.
 */
final class SheetReader
{
    /** What an exported blank cell looks like (Cell), read back as null. */
    private const BLANKS = ['—', '-', 'n/a', 'na', 'null'];

    /** @param  array<string, int>  $map  column key => cell index */
    private function __construct(
        private readonly RowSource $source,
        private readonly Generator $body,
        private readonly array $map,
        private readonly int $headingLine,
    ) {}

    /**
     * @param  array<string, string>  $columns  column key => label
     *
     * @throws SheetFormatException when the file cannot be opened or is empty
     */
    public static function open(string $path, SheetFormat $format, array $columns): self
    {
        $source = $format === SheetFormat::Csv
            ? new CsvRowSource($path)
            : new SpreadsheetRowSource($path, $format);

        $rows = $source->rows();
        $heading = self::firstRow($rows);

        if ($heading === null) {
            $source->close();

            throw new SheetFormatException(
                'The file is empty — it needs a heading row and at least one row of data.',
            );
        }

        [$line, $cells] = $heading;

        return new self($source, $rows, self::mapHeadings($cells, $columns), $line);
    }

    /**
     * Which of the module's columns this file actually carries. The importer
     * checks its required ones against this before reading a single row, so a
     * file with the wrong headings fails once instead of once per row.
     *
     * @return array<int, string>
     */
    public function found(): array
    {
        return array_keys($this->map);
    }

    /**
     * Data rows as `column key => value`, each with the file's own line
     * number so a failure can tell the admin which row to fix.
     *
     * @return Generator<int, array{int, array<string, string|null>}>
     */
    public function rows(): Generator
    {
        $line = $this->headingLine;

        while ($this->body->valid()) {
            $cells = $this->body->current();
            $this->body->next();
            $line++;

            if (self::isBlank($cells)) {
                continue;
            }

            yield [$line, $this->assoc($cells)];
        }

        $this->close();
    }

    public function close(): void
    {
        $this->source->close();
    }

    /** @return array<string, string|null> */
    private function assoc(array $cells): array
    {
        $row = [];

        foreach ($this->map as $key => $index) {
            // Cell prefixes a leading = + - @ with a quote on the way out;
            // take it off again, or "+91 98…" would not survive a round trip.
            $value = preg_replace('/^\'(?=[=+\-@])/', '', trim((string) ($cells[$index] ?? '')));

            $row[$key] = $value === '' || in_array(mb_strtolower($value), self::BLANKS, true)
                ? null
                : $value;
        }

        return $row;
    }

    private static function isBlank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * The first row with anything on it, BOM stripped from its first cell,
     * with the line it was found on — a file may well open with a blank row.
     *
     * @param  Generator<int, array<int, string|null>>  $rows
     * @return array{int, array<int, string|null>}|null
     */
    private static function firstRow(Generator $rows): ?array
    {
        $line = 0;

        while ($rows->valid()) {
            $cells = $rows->current();
            $rows->next();
            $line++;

            $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($cells[0] ?? ''));

            if (! self::isBlank($cells)) {
                return [$line, $cells];
            }
        }

        return null;
    }

    /**
     * Heading row => `column key => index`. The first column that matches
     * wins, so a duplicated heading cannot silently shadow the earlier one.
     *
     * @param  array<string, string>  $columns
     * @return array<string, int>
     */
    private static function mapHeadings(array $heading, array $columns): array
    {
        $aliases = [];

        foreach ($columns as $key => $label) {
            $aliases[self::slug($key)] = $key;
            $aliases[self::slug($label)] = $key;
        }

        $map = [];

        foreach ($heading as $index => $cell) {
            $key = $aliases[self::slug((string) $cell)] ?? null;

            if ($key !== null && ! array_key_exists($key, $map)) {
                $map[$key] = $index;
            }
        }

        return $map;
    }

    /**
     * "Assigned MR (email)" and "assigned_mr" both become `assigned_mr`: the
     * star marking a compulsory column, the bracketed hint and the case are
     * all decoration an admin may well retype differently.
     */
    private static function slug(string $value): string
    {
        return Str::of($value)
            ->replaceMatches('/\(.*?\)/', ' ')
            ->replace('*', ' ')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->value();
    }
}
