<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'outlet_id', 'category_id', 'name', 'description', 'price', 'is_active', 'is_available', 'photo_path'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    /**
     * Address of the menu photo, or null. The version changes with every upload,
     * so browsers may cache the image for long.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path === null
            ? null
            : route('menu.foto', $this).'?v='.substr(md5($this->photo_path), 0, 8);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The recipe: ingredient use per portion, in the ingredient's unit.
     */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredients')->withPivot('quantity')->withTimestamps();
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class)->withTimestamps();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
