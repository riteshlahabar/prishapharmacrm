<?php

namespace App\Modules\Reports\Support;

use App\Core\Support\Sheet\CsvStream;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A report as CSV.
 *
 * The writing itself moved to `App\Core\Support\Sheet` when the masters grew
 * import/export, so a report, a client export and a call export agree on the
 * BOM, the no-store headers and the formula-injection guard. What stays here
 * is the one thing specific to this module: a report's filename carries its
 * **period**, because a report is always of a span.
 */
final class CsvDownload
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function make(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return CsvStream::stream($filename, $headings, $rows);
    }

    /** A filename that sorts by report and date in a downloads folder. */
    public static function filename(string $report, array $filters): string
    {
        $from = str_replace('-', '', (string) ($filters['date_from'] ?? ''));
        $to = str_replace('-', '', (string) ($filters['date_to'] ?? ''));
        $span = $from !== '' ? "_{$from}-{$to}" : '';

        return "prisha_{$report}{$span}.csv";
    }
}
