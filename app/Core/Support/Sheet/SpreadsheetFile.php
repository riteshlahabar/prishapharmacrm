<?php

namespace App\Core\Support\Sheet;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Writes an .xlsx or .xls download: the same headings and rows as the CSV,
 * with the header row highlighted and frozen and the columns sized to fit.
 *
 * Built to a temporary file and sent with `deleteFileAfterSend`, because
 * neither Excel format can be streamed — both need the whole workbook before
 * the first byte is valid. That is also why CSV stays the format to offer for
 * a very large export.
 */
final class SpreadsheetFile
{
    /** Cuba's teal header, so a download looks like the table it came from. */
    private const HEADER_FILL = 'FF0F8B8D';

    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(
        string $filename,
        SheetFormat $format,
        string $sheetTitle,
        array $headings,
        iterable $rows,
    ): BinaryFileResponse {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(self::sheetName($sheetTitle));

        $sheet->fromArray($headings, null, 'A1');

        $line = 2;

        foreach ($rows as $row) {
            $sheet->fromArray(array_map(Cell::value(...), array_values($row)), null, "A{$line}");
            $line++;
        }

        self::style($sheet, count($headings), $line - 1);

        $path = tempnam(sys_get_temp_dir(), 'prisha_export_');

        IOFactory::createWriter($book, $format->phpSpreadsheetType())->save($path);
        $book->disconnectWorksheets();

        return response()->download($path, $filename, [
            'Content-Type' => $format->contentType(),
            // Per-viewer and per-filter: a cached copy would leak rows.
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend();
    }

    /**
     * A tab name Excel will accept: at most 31 characters and none of
     * `[ ] : * ? / \`, which it refuses the whole file for.
     *
     * Replaced one character at a time rather than with a class pattern —
     * a regex holding both brackets and a backslash is the kind that works
     * until someone edits it.
     */
    private static function sheetName(string $title): string
    {
        $clean = trim(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $title));

        return mb_substr($clean === '' ? 'Export' : $clean, 0, 31);
    }

    /** Header highlighted, header frozen, columns auto-sized, rows banded. */
    private static function style(Worksheet $sheet, int $columns, int $lastRow): void
    {
        if ($columns === 0) {
            return;
        }

        $last = $sheet->getCell([$columns, 1])->getColumn();

        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => self::HEADER_FILL]],
            'alignment' => ['vertical' => 'center'],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(22);
        // The heading stays put while an admin scrolls a few thousand rows.
        $sheet->freezePane('A2');

        for ($column = 1; $column <= $columns; $column++) {
            $sheet->getColumnDimensionByColumn($column)->setAutoSize(true);
        }

        if ($lastRow > 1) {
            $sheet->setAutoFilter("A1:{$last}{$lastRow}");
        }
    }
}
