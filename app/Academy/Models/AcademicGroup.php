<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'professor_id',
        'capacity',
        'enrolled_count',
        'start_time',
        'end_time',
        'days_of_week',
        'tolerance_minutes',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'enrolled_count' => 'integer',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'tolerance_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function professor(): BelongsTo
    {
        return $this->belongsTo(\App\Shared\Models\Employee::class, 'professor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(AcademicEnrollment::class, 'group_id');
    }

    public function teacherSchedules(): HasMany
    {
        return $this->hasMany(\App\Shared\Models\TeacherSchedule::class, 'group_id');
    }

    public function getDaysOfWeekArrayAttribute(): array
    {
        return explode(',', $this->days_of_week);
    }
}
