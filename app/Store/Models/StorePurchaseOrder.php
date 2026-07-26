<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorePurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'store_purchase_orders';

    protected $fillable = [
        'supplier_id',
        'order_number',
        'status',
        'total_amount',
        'expected_date',
        'received_at',
        'notes',
        'registered_by',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'expected_date' => 'date',
        'received_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(StoreSupplier::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }
}
