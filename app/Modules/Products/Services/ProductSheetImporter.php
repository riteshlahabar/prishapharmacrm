<?php

namespace App\Modules\Products\Services;

use App\Core\Support\Sheet\ImportReport;
use App\Core\Support\Sheet\RowImporter;
use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\Products\Services\Contracts\ProductServiceInterface;
use App\Modules\Products\Services\Contracts\ProductSheetImporterInterface;
use App\Modules\Products\Support\ProductSheetColumns;
use Illuminate\Validation\Rule;

/**
 * Products from a .csv, .xlsx or .xls file.
 *
 * **Name is the key.** A row whose name is already in the catalogue updates
 * that product; anything else is a new one. Name is the column the database
 * makes unique — two products with one name make the app dropdown a guess —
 * so an admin re-importing a corrected price list gets new prices rather than
 * a second catalogue.
 *
 * That makes this the bulk re-pricing tool: export, edit the Cost column in
 * Excel, import. Rules are the panel form's rules (StoreProductRequest) and
 * writing goes through ProductService, so a stock figure cannot arrive
 * negative or a cost beyond the column.
 *
 * The loop, the line numbers and the report belong to RowImporter.
 */
class ProductSheetImporter extends RowImporter implements ProductSheetImporterInterface
{
    /** What the Status column accepts, in either direction. */
    private const ACTIVE_WORDS = ['active', 'yes', 'y', '1', 'true'];

    private const INACTIVE_WORDS = ['inactive', 'no', 'n', '0', 'false'];

    public function __construct(
        private readonly ProductServiceInterface $products,
        // In-module: whether this name is in the catalogue is a question
        // about persistence, not a business rule.
        private readonly ProductRepositoryInterface $repository,
    ) {}

    public function columns(): array
    {
        return ProductSheetColumns::importable();
    }

    public function requiredColumns(): array
    {
        return ProductSheetColumns::REQUIRED;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'box_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'cost' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'is_active' => ['nullable', 'string', Rule::in([...self::ACTIVE_WORDS, ...self::INACTIVE_WORDS])],
        ];
    }

    protected function messages(): array
    {
        return [
            'box_qty.integer' => 'Stock must be a whole number of boxes.',
            'box_qty.min' => 'Stock cannot be negative.',
            'cost.numeric' => 'The cost must be a number — figures only, with no ₹ sign or commas.',
            'cost.min' => 'A cost cannot be negative.',
            'is_active.in' => 'The status must be "active" or "inactive".',
        ];
    }

    /**
     * Normalise before validating.
     *
     * The number columns are stripped of what a spreadsheet puts there by
     * itself — a thousands comma, a currency symbol, a stray space — because
     * "₹1,250.00" is what an admin's own price list actually holds, and
     * failing the row for it would be an import nobody can use.
     */
    protected function prepare(array $row): array
    {
        foreach (['box_qty', 'cost'] as $key) {
            if (($row[$key] ?? null) !== null) {
                $row[$key] = str_replace(['₹', ',', ' ', "\u{00A0}"], '', (string) $row[$key]);
            }
        }

        if (($row['is_active'] ?? null) !== null) {
            $row['is_active'] = mb_strtolower(trim((string) $row['is_active']));
        }

        return $row;
    }

    /** Upsert one product by name. */
    protected function persist(array $row): string
    {
        $payload = $this->payload($row);
        $existing = $this->repository->findByName($payload['name']);

        if ($existing === null) {
            $this->products->create($payload);

            return ImportReport::CREATED;
        }

        // Nothing to write is worth saying: an admin re-importing an
        // unchanged price list wants to see that nothing moved.
        if (! $this->changes($existing, $payload)) {
            return ImportReport::SKIPPED;
        }

        $this->products->update($existing->id, $payload);

        return ImportReport::UPDATED;
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    private function payload(array $row): array
    {
        return [
            'name' => trim((string) $row['name']),
            'box_qty' => (int) $row['box_qty'],
            'cost' => round((float) $row['cost'], 2),
            // Absent means active: a file of products is a file of products
            // to offer, the same default as the form's checked box.
            'is_active' => ! in_array((string) ($row['is_active'] ?? 'active'), self::INACTIVE_WORDS, true),
        ];
    }

    /**
     * Would this write change anything? The cost is compared as a rounded
     * float, because the column is `decimal(10,2)` and reads back as a
     * string — `"119.50"` and `119.5` are the same price.
     *
     * @param  array<string, mixed>  $payload
     */
    private function changes(object $current, array $payload): bool
    {
        return (string) $current->name !== $payload['name']
            || (int) $current->box_qty !== $payload['box_qty']
            || round((float) $current->cost, 2) !== $payload['cost']
            || (bool) $current->is_active !== $payload['is_active'];
    }
}
