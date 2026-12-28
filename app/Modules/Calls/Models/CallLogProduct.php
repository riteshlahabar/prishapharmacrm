<?php

namespace App\Modules\Calls\Models;

use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product line on a call log: how many boxes, what a box cost on the day,
 * and *what* — a catalogue product, or a name the caller typed for something
 * not in it. Exactly one of `product_id` and `custom_name` is set. The
 * call-side twin of VisitProduct.
 */
#[Fillable(['call_log_id', 'product_id', 'custom_name', 'box_qty', 'unit_cost'])]
class CallLogProduct extends Model
{
    protected $table = 'call_log_products';

    protected function casts(): array
    {
        return [
            'box_qty' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function callLog(): BelongsTo
    {
        return $this->belongsTo(CallLog::class, 'call_log_id');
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

    /** A one-off the caller typed in, rather than a catalogue product. */
    public function isCustom(): bool
    {
        return $this->product_id === null;
    }

    public function productName(): string
    {
        if ($this->isCustom()) {
            return (string) $this->custom_name;
        }

        return $this->product?->name ?? 'Product #'.$this->product_id;
    }
}
