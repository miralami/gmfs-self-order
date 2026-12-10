<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot of one add-on in an order line: name and price at the time of ordering.
 */
class CheckoutItemAddon extends Model
{
    protected $fillable = ['checkout_item_id', 'addon_id', 'addon_name', 'price'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(CheckoutItem::class, 'checkout_item_id');
    }
}
