<?php

namespace App\Core\Support\Sheet;

use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * The application's one export door: give it a noun, a format, the headings
 * and the rows, and it answers with the download.
 *
 * It owns the dispatch (CSV streams, Excel is built to a temp file) and the
 * filename, so every export in the panel names its file the same way and no
 * controller has to know which formats exist.
 */
final class SheetWriter
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  list<int>  $textColumns  0-based columns Excel must keep as text
     */
    public static function download(
        string $noun,
        SheetFormat $format,
        array $headings,
        iterable $rows,
        ?string $from = null,
        ?string $to = null,
        array $textColumns = [],
    ): Response {
        $filename = self::filename($noun, $format, $from, $to);

        return $format === SheetFormat::Csv
            ? CsvStream::stream($filename, $headings, $rows)
            : SpreadsheetFile::download($filename, $format, ucfirst($noun), $headings, $rows, $textColumns);
    }

    /**
     * `prisha_clients_01-12-2026.xlsx`, or with a period
     * `prisha_calls_01-11-2026_to_30-11-2026.csv`.
     *
     * Dates are dd-mm-yyyy, the format the whole panel uses, so a downloads
     * folder reads the same way as the screen the file came from.
     */
    public static function filename(string $noun, SheetFormat $format, ?string $from = null, ?string $to = null): string
    {
        $span = match (true) {
            $from !== null && $to !== null => self::day($from).'_to_'.self::day($to),
            $from !== null => 'from_'.self::day($from),
            $to !== null => 'upto_'.self::day($to),
            default => Carbon::now()->format('d-m-Y'),
        };

        return "prisha_{$noun}_{$span}.".$format->extension();
    }

    /** A filter date as dd-mm-yyyy, or its raw text when it is not a date. */
    private static function day(string $date): string
    {
        try {
            return Carbon::parse($date)->format('d-m-Y');
        } catch (\Throwable) {
            return preg_replace('/[^0-9A-Za-z-]/', '', $date) ?: 'all';
        }
    }
}
