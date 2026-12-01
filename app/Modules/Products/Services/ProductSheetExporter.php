<?php

namespace App\Modules\Products\Services;

use App\Core\Support\Sheet\SheetFormat;
use App\Core\Support\Sheet\SheetWriter;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Services\Contracts\ProductServiceInterface;
use App\Modules\Products\Services\Contracts\ProductSheetExporterInterface;
use App\Modules\Products\Support\ProductSheetColumns;
use Symfony\Component\HttpFoundation\Response;

/**
 * The product catalogue as a .csv, .xlsx or .xls download.
 *
 * Rows come from `ProductService::stream`, with the filters the list is
 * showing, so the file and the screen are the same rows. Mapping a product
 * onto a row is all that lives here.
 */
class ProductSheetExporter implements ProductSheetExporterInterface
{
    public function __construct(private readonly ProductServiceInterface $products) {}

    public function download(array $filters, SheetFormat $format): Response
    {
        $columns = ProductSheetColumns::exportable();

        return SheetWriter::download(
            'products',
            $format,
            array_values($columns),
            $this->rows($filters, array_keys($columns)),
        );
    }

    public function template(SheetFormat $format): Response
    {
        return SheetWriter::download(
            'products_import_template',
            $format,
            ProductSheetColumns::templateHeadings(),
            [ProductSheetColumns::templateExample()],
        );
    }

    /**
     * A generator, so the lazy query behind it stays lazy all the way to the
     * response: the writer pulls a row, writes it and forgets it.
     *
     * @param  array<int, string>  $keys
     * @return iterable<int, array<int, mixed>>
     */
    private function rows(array $filters, array $keys): iterable
    {
        foreach ($this->products->stream($filters) as $product) {
            $cells = $this->cells($product);

            yield array_map(fn (string $key) => $cells[$key] ?? null, $keys);
        }
    }

    /**
     * A product as `column key => value`.
     *
     * Stock and cost are written as **numbers**, not as "240 boxes" or
     * "₹119.50": an admin exports the catalogue to re-price it in Excel, and
     * a column they cannot total or sort is no use for that. The import
     * reads the same plain numbers back.
     *
     * @return array<string, mixed>
     */
    private function cells(Product $product): array
    {
        return [
            'name' => $product->name,
            'box_qty' => (int) $product->box_qty,
            'cost' => number_format((float) $product->cost, 2, '.', ''),
            'is_active' => $product->is_active ? 'active' : 'inactive',
            // dd-mm-yyyy, the panel's format everywhere (the application runs
            // in Asia/Kolkata, so this is already local).
            'created_at' => $product->created_at?->format('d-m-Y'),
        ];
    }
}
