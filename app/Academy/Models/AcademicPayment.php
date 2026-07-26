<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'enrollment_id',
        'cash_session_id',
        'amount',
        'original_amount',
        'discount_amount',
        'payment_method',
        'promotion_id',
        'receipt_number',
        'notes',
        'registered_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(AcademicEnrollment::class);
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\CashSession::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(AcademicPromotion::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }
}
