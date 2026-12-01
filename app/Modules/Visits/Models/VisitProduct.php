<?php

namespace App\Modules\Visits\Models;

use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product line on a visit: how many boxes, what a box cost on the day
 * (see the create migration for why that is stored), and *what* — either a
 * catalogue product or a name the rep typed for something not in it.
 *
 * Exactly one of `product_id` and `custom_name` is set. Which one is the only
 * difference between the two kinds of line: the quantity, the cost and the
 * total are read and totalled the same way for both.
 */
#[Fillable(['visit_id', 'product_id', 'custom_name', 'box_qty', 'unit_cost'])]
class VisitProduct extends Model
{
    protected $table = 'visit_products';

    protected function casts(): array
    {
        return [
            'box_qty' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Boxes × the cost that was quoted, not today's. */
    public function lineTotal(): float
    {
        return round($this->box_qty * (float) $this->unit_cost, 2);
    }

    /**
     * A one-off the rep typed in, rather than something from the catalogue.
     * Read off `product_id` and not `custom_name`: the foreign key is what
     * the panel, the API and the delete rules all turn on.
     */
    public function isCustom(): bool
    {
        return $this->product_id === null;
    }

    /**
     * What to call this line: the rep's own wording for a custom one, the
     * product's current name for a catalogue one, or a placeholder if that
     * product is somehow gone.
     */
    public function productName(): string
    {
        if ($this->isCustom()) {
            return (string) $this->custom_name;
        }

        return $this->product?->name ?? 'Product #'.$this->product_id;
    }
}
