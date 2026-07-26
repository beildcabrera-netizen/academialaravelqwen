<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreProductVariant extends Model
{
    use HasFactory;

    protected $table = 'store_product_variants';

    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'attributes',
        'sale_price',
        'cost_price',
        'stock',
        'minimum_stock',
        'is_active',
    ];

    protected $casts = [
        'attributes' => 'array',
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'stock' => 'integer',
        'minimum_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }
}
