<?php

namespace App\Core\Support\Sheet;

/**
 * The three spreadsheet formats the panel imports and exports: CSV, Excel
 * 2007+ (.xlsx) and legacy Excel (.xls).
 *
 * One enum rather than strings scattered through controllers: a new format is
 * added here and every export button, upload rule and reader follows.
 */
enum SheetFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';
    case Xls = 'xls';

    /** What an export button asks for; anything unknown falls back to CSV. */
    public static function fromRequest(?string $value): self
    {
        return self::tryFrom(strtolower(trim((string) $value))) ?? self::Csv;
    }

    /** What an upload turned out to be, by its extension. */
    public static function fromExtension(?string $extension): ?self
    {
        return self::tryFrom(strtolower(trim((string) $extension)));
    }

    public function extension(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::Csv => 'CSV',
            self::Xlsx => 'Excel (.xlsx)',
            self::Xls => 'Excel 97-2003 (.xls)',
        };
    }

    /** The `mimes:` rule for an upload — the three we can actually read. */
    public static function uploadRule(): string
    {
        return 'mimes:csv,txt,xlsx,xls';
    }

    /** @return array<int, string> */
    public static function extensions(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv; charset=UTF-8',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Xls => 'application/vnd.ms-excel',
        };
    }

    /** The PhpSpreadsheet writer/reader name for the binary formats. */
    public function phpSpreadsheetType(): string
    {
        return match ($this) {
            self::Csv => 'Csv',
            self::Xlsx => 'Xlsx',
            self::Xls => 'Xls',
        };
    }
}
