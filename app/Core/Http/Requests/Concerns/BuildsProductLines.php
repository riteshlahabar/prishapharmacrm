<?php

namespace App\Core\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * The product rows a visit or a call is filed or amended with — defined once,
 * because all four requests take exactly the same ones and a rule that drifted
 * between them would be a hole in one of them. In Core, so that Visits and
 * Calls share it without reaching into each other.
 *
 * A row is one of two kinds:
 *
 * - **catalogue** — `product_id` + `box_qty`, priced server-side;
 * - **custom** — `name` + `amount`, for a one-off order the admin has not
 *   added to the catalogue yet, with an optional `box_qty`.
 *
 * `required_without` across the pair is what makes it "one or the other":
 * a row must either point at a product or name something, and a row that does
 * neither is rejected rather than silently dropped.
 *
 * Nothing here is required overall — most entries carry no products at all.
 */
trait BuildsProductLines
{
    /** @return array<string, array<int, mixed>> */
    protected function productLineRules(): array
    {
        return [
            'products' => ['sometimes', 'array', 'max:50'],
            // Either this...
            'products.*.product_id' => [
                'nullable',
                'required_without:products.*.name',
                'integer',
                Rule::exists('products', 'id'),
            ],
            // ...or this pair, for something not in the catalogue.
            'products.*.name' => [
                'nullable',
                'required_without:products.*.product_id',
                'string',
                'max:150',
            ],
            'products.*.amount' => [
                'nullable',
                'required_with:products.*.name',
                'numeric',
                'min:0.01',
                'max:99999999',
            ],
            // Needed on a catalogue line, optional on a custom one — where a
            // blank means the single box a one-off item usually is.
            'products.*.box_qty' => [
                'nullable',
                'required_with:products.*.product_id',
                'integer',
                'min:1',
                'max:100000',
            ],
        ];
    }

    /** @return array<string, string> */
    protected function productLineMessages(): array
    {
        return [
            'products.*.product_id.exists' => 'One of those products no longer exists.',
            'products.*.product_id.required_without' => 'Choose a product, or give the item a name.',
            'products.*.name.required_without' => 'Give the item a name, or choose a product.',
            'products.*.name.max' => 'An item name cannot be longer than 150 characters.',
            'products.*.amount.required_with' => 'Enter the amount for that item.',
            'products.*.amount.min' => 'An amount must be more than zero.',
            'products.*.amount.numeric' => 'An amount must be a number.',
            'products.*.box_qty.required_with' => 'A product line needs a box quantity.',
            'products.*.box_qty.min' => 'A product line needs at least one box.',
        ];
    }

    /**
     * The rows as posted, normalised to the shape `ProductLineBuilder` reads.
     * Shape only: pricing, de-duplication and the one-box default are that
     * service's job, not validation's.
     *
     * @return array<int, array{product_id: int, box_qty: int, name: string, amount: float}>
     */
    protected function productLines(): array
    {
        return collect($this->input('products', []))
            ->filter(fn ($row) => is_array($row))
            ->map(fn (array $row) => [
                'product_id' => (int) ($row['product_id'] ?? 0),
                'box_qty' => (int) ($row['box_qty'] ?? 0),
                'name' => trim((string) ($row['name'] ?? '')),
                'amount' => (float) ($row['amount'] ?? 0),
            ])
            ->values()
            ->all();
    }
}
