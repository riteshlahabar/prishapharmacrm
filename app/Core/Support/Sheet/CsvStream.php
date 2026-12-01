<?php

namespace App\Core\Support\Sheet;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a table as a CSV download — the one place the application writes a
 * .csv. SheetWriter dispatches here for CSV and to SpreadsheetFile for the
 * two Excel formats.
 *
 * Streamed rather than built in memory: the client book or a year of calls is
 * exactly the download that would otherwise exhaust the request's memory
 * limit, which is why CSV stays the format to pick for a very large export.
 */
final class CsvStream
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function stream(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'wb');

            // Excel reads a UTF-8 CSV as the local 8-bit codepage unless the
            // file opens with a BOM, which mangles any non-ASCII name.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $headings);

            foreach ($rows as $row) {
                fputcsv($out, array_map(Cell::text(...), $row));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => SheetFormat::Csv->contentType(),
            // An export is per-viewer and per-filter; a cached copy served to
            // the next person would leak rows they may not see.
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
