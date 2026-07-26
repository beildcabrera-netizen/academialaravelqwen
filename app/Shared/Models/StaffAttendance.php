<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    use HasFactory;

    protected $table = 'staff_attendance';

    protected $fillable = [
        'employee_id',
        'date',
        'entry_time',
        'exit_time',
        'status',
        'pause_started_at',
        'pause_minutes',
        'raw_hours',
        'payable_hours',
        'late_minutes',
        'policy_applied',
        'method',
        'registered_by',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'pause_started_at' => 'datetime',
        'pause_minutes' => 'integer',
        'raw_hours' => 'decimal:2',
        'payable_hours' => 'decimal:2',
        'late_minutes' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
