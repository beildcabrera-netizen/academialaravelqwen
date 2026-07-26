<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'group_id',
        'plan_id',
        'start_date',
        'end_date',
        'price_paid',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'price_paid' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\Student::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AcademicPlan::class);
    }

    public function freezes(): HasMany
    {
        return $this->hasMany(AcademicFreeze::class);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }
}
