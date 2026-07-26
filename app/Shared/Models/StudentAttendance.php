<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    use HasFactory;

    protected $table = 'student_attendance';

    protected $fillable = [
        'student_id',
        'date',
        'entry_time',
        'schedule_window_start',
        'schedule_window_end',
        'minutes_late',
        'is_within_window',
        'method',
        'registered_by',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'entry_time' => 'datetime',
        'schedule_window_start' => 'datetime',
        'schedule_window_end' => 'datetime',
        'minutes_late' => 'integer',
        'is_within_window' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
