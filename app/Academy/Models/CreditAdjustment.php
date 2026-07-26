<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'amount',
        'reason',
        'applied_to_payment_id',
        'registered_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\Student::class);
    }

    public function appliedToPayment(): BelongsTo
    {
        return $this->belongsTo(AcademicPayment::class, 'applied_to_payment_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }
}
