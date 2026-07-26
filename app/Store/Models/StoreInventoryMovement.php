<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StoreInventoryMovement extends Model
{
    use HasFactory;

    protected $table = 'store_inventory_movement';

    protected $fillable = [
        'product_id',
        'variant_id',
        'type',
        'quantity',
        'previous_stock',
        'new_stock',
        'reason',
        'reference_type',
        'reference_id',
        'registered_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'previous_stock' => 'integer',
        'new_stock' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(StoreProductVariant::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
