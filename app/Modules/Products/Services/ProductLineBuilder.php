<?php

namespace App\Modules\Products\Services;

use App\Modules\Products\Services\Contracts\ProductLineBuilderInterface;
use App\Modules\Products\Services\Contracts\ProductServiceInterface;

/**
 * Turns the product rows an app posted into the rows `visit_products` and
 * `call_log_products` take.
 *
 * Two kinds arrive mixed in one list:
 *
 * - a **catalogue** line (`product_id` + `box_qty`), priced by
 *   `ProductService` as a box costs today;
 * - a **custom** line (`name` + `amount`, and `box_qty` if it was more than
 *   one), which carries its own price because there is no product to look
 *   one up on. A one-off order the admin has not added yet.
 *
 * A class of its own and not more of `ProductService`, because a custom line is
 * not a product: the catalogue is never taught about names that are not in it.
 */
class ProductLineBuilder implements ProductLineBuilderInterface
{
    public function __construct(
        private readonly ProductServiceInterface $products,
    ) {}

    public function build(array $rows): array
    {
        return array_merge(
            $this->products->priceLines(array_filter($rows, fn (array $row) => ! $this->isCustom($row))),
            $this->customLines(array_filter($rows, fn (array $row) => $this->isCustom($row))),
        );
    }

    /**
     * A row is custom when it names something instead of pointing at a
     * product. The form request has already rejected a row that does neither.
     *
     * @param  array<string, mixed>  $row
     */
    private function isCustom(array $row): bool
    {
        return ($row['product_id'] ?? 0) <= 0 && trim((string) ($row['name'] ?? '')) !== '';
    }

    /**
     * Custom rows are **not** de-duplicated the way catalogue ones are: two
     * lines named the same are two different one-off items as far as anyone
     * can tell, and merging them would invent a quantity nobody entered.
     *
     * An absent or unreadable quantity is one box — the field is optional on
     * the form, and a custom line always stands for at least one of
     * something.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{custom_name: string, box_qty: int, unit_cost: string}>
     */
    private function customLines(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $amount = round((float) ($row['amount'] ?? 0), 2);

            if ($amount <= 0) {
                continue;
            }

            $qty = (int) ($row['box_qty'] ?? 0);

            $lines[] = [
                'product_id' => null,
                'custom_name' => trim((string) $row['name']),
                'box_qty' => $qty > 0 ? $qty : 1,
                'unit_cost' => number_format($amount, 2, '.', ''),
            ];
        }

        return $lines;
    }
}
