<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $table = 'payroll_record';

    protected $fillable = [
        'employee_id',
        'period_start',
        'period_end',
        'raw_hours',
        'payable_hours',
        'hourly_rate_snapshot',
        'fixed_salary_snapshot',
        'salary_type_snapshot',
        'attendance_policy_snapshot',
        'suggested_amount',
        'paid_amount',
        'payment_method',
        'status',
        'justification',
        'notes',
        'registered_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'raw_hours' => 'decimal:2',
        'payable_hours' => 'decimal:2',
        'hourly_rate_snapshot' => 'decimal:2',
        'fixed_salary_snapshot' => 'decimal:2',
        'suggested_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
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
