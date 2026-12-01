<?php

namespace App\Modules\Products\Support;

/**
 * The product file's columns, in one place: what an export writes, what an
 * import reads, and what the template offers.
 *
 * Four fields, which is the whole product (docs/modules/products.md) — so an
 * exported file is a complete catalogue and imports straight back.
 */
final class ProductSheetColumns
{
    /** Compulsory — a row without these cannot become a product. */
    public const REQUIRED = ['name', 'box_qty', 'cost'];

    /** @return array<string, string> */
    public static function importable(): array
    {
        return [
            'name' => 'Name',
            'box_qty' => 'Box Qty',
            'cost' => 'Cost Per Box',
            'is_active' => 'Status (active/inactive)',
        ];
    }

    /**
     * The export's columns: everything importable, plus when the product was
     * added. The extra column is read-only — SheetReader ignores a heading it
     * does not know, so an exported file still imports.
     *
     * @return array<string, string>
     */
    public static function exportable(): array
    {
        return self::importable() + ['created_at' => 'Added On'];
    }

    /**
     * The template's heading row, compulsory columns starred.
     *
     * @return array<int, string>
     */
    public static function templateHeadings(): array
    {
        $headings = [];

        foreach (self::importable() as $key => $label) {
            $headings[] = in_array($key, self::REQUIRED, true) ? "{$label} *" : $label;
        }

        return $headings;
    }

    /**
     * One filled-in row, so the template shows that stock is a whole number
     * and a cost is rupees and paise rather than describing it in prose.
     *
     * @return array<int, string>
     */
    public static function templateExample(): array
    {
        return ['Paracetamol 500mg', '240', '119.50', 'active'];
    }
}
