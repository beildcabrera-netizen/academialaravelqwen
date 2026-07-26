<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreProduct extends Model
{
    use HasFactory;

    protected $table = 'store_products';

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'description',
        'sale_price',
        'cost_price',
        'stock',
        'minimum_stock',
        'image_url',
        'has_variants',
        'is_active',
    ];

    protected $casts = [
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'stock' => 'integer',
        'minimum_stock' => 'integer',
        'has_variants' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(StoreProductVariant::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(StoreSaleItem::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(StoreInventoryMovement::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }
}
