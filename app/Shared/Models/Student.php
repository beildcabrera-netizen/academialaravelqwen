<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'person_id',
        'tutor_person_id',
        'tutor_name',
        'tutor_phone',
        'enrollment_date',
        'is_active',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function tutorPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'tutor_person_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(\App\Academy\Models\AcademicEnrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(\App\Academy\Models\AcademicPayment::class);
    }

    public function creditAdjustments(): HasMany
    {
        return $this->hasMany(\App\Academy\Models\CreditAdjustment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }
}
