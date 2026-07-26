<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicFreeze extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'start_date',
        'end_date',
        'reason',
        'is_retroactive',
        'registered_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_retroactive' => 'boolean',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(AcademicEnrollment::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\User::class, 'registered_by');
    }
}
