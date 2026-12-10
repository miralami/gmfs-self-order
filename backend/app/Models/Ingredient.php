<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One raw material of one gerai. Stock is a whole number in `unit` (gram, ml, pcs).
 */
class Ingredient extends Model
{
    public const UNITS = ['gram', 'ml', 'pcs', 'porsi'];

    protected $fillable = ['tenant_id', 'name', 'unit', 'stock', 'low_stock_threshold', 'is_active'];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function isLow(): bool
    {
        return $this->stock <= $this->low_stock_threshold;
    }
}
