<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ledger row for one stock change. `change` is negative when stock goes down.
 */
class InventoryMovement extends Model
{
    public const REASON_ORDER = 'pesanan';

    public const REASON_RELEASE = 'batal';

    public const REASON_RESTOCK = 'restok';

    public const REASON_CORRECTION = 'koreksi';

    protected $fillable = ['ingredient_id', 'checkout_id', 'user_id', 'change', 'stock_after', 'reason', 'note'];

    protected function casts(): array
    {
        return [
            'change' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
