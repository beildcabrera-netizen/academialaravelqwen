<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreSaleItem extends Model
{
    use HasFactory;

    protected $table = 'store_sale_items';

    protected $fillable = [
        'sale_id',
        'product_id',
        'variant_id',
        'quantity',
        'unit_price',
        'discount_amount',
        'total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'sale_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(StoreProductVariant::class);
    }
}
