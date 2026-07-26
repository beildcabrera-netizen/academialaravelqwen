<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shift',
        'opening_amount',
        'closing_amount',
        'status',
        'opened_at',
        'closed_at',
        'discrepancy_amount',
        'discrepancy_pending_review',
        'force_closed_by',
        'force_close_notes',
    ];

    protected $casts = [
        'opening_amount' => 'decimal:2',
        'closing_amount' => 'decimal:2',
        'discrepancy_amount' => 'decimal:2',
        'discrepancy_pending_review' => 'boolean',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function forceClosedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'force_closed_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(\App\Academy\Models\AcademicPayment::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(\App\Store\Models\StoreSale::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'open';
    }
}
