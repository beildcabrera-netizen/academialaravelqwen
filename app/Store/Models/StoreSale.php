<?php

namespace App\Store\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreSale extends Model
{
    use HasFactory;

    protected $table = 'store_sales';

    protected $fillable = [
        'cash_session_id',
        'ticket_number',
        'subtotal',
        'discount_amount',
        'discount_type',
        'discount_value',
        'discount_authorized_by',
        'discount_justification',
        'total',
        'payment_method',
        'notes',
        'registered_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\CashSession::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }

    public function discountAuthorizedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'discount_authorized_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreSaleItem::class, 'sale_id');
    }
}
