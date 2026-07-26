<?php

namespace App\Shared\Services;

use App\Shared\Models\StaffAttendance;
use App\Shared\Models\Employee;
use App\Shared\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StaffAttendanceService
{
    /**
     * Record an employee check-in for today.
     *
     * @param Employee $employee The employee checking in
     * @param User $registeredBy The user registering the check-in
     * @param string $method The check-in method (e.g. 'barcode', 'manual')
     *
     * @return StaffAttendance
     */
    public function checkIn(Employee $employee, User $registeredBy, string $method = 'barcode'): StaffAttendance
    {
        $today = Carbon::today();
        $existing = StaffAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->where('status', '!=', 'completed')
            ->first();

        if ($existing) {
            throw new \Exception('El empleado ya tiene un registro de asistencia activo para hoy.');
        }

        return StaffAttendance::create([
            'employee_id' => $employee->id,
            'date' => $today,
            'entry_time' => now(),
            'status' => 'inside',
            'method' => $method,
            'registered_by' => $registeredBy->id,
        ]);
    }

    /**
     * Record an employee check-out, calculating payable hours.
     *
     * @param Employee $employee The employee checking out
     * @param User $registeredBy The user registering the check-out
     *
     * @return StaffAttendance
     */
    public function checkOut(Employee $employee, User $registeredBy): StaffAttendance
    {
        $today = Carbon::today();
        $attendance = StaffAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->where('status', 'inside')
            ->first();

        if (! $attendance) {
            throw new \Exception('No se encontró un registro de entrada activo para hoy.');
        }

        $exitTime = now();
        $rawHours = $attendance->entry_time->diffInMinutes($exitTime) / 60;
        $rawHours -= $attendance->pause_minutes / 60;

        $payableHours = $this->calculatePayableHours($employee, $rawHours, $attendance->late_minutes);

        $attendance->update([
            'exit_time' => $exitTime,
            'status' => 'completed',
            'raw_hours' => round($rawHours, 2),
            'payable_hours' => round($payableHours, 2),
        ]);

        return $attendance->fresh();
    }

    /**
     * Pause an active employee attendance record.
     *
     * @param Employee $employee The employee to pause
     *
     * @return StaffAttendance
     */
    public function pause(Employee $employee): StaffAttendance
    {
        $today = Carbon::today();
        $attendance = StaffAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->where('status', 'inside')
            ->first();

        if (! $attendance) {
            throw new \Exception('No se encontró un registro de entrada activo para hoy.');
        }

        $attendance->update([
            'status' => 'paused',
            'pause_started_at' => now(),
        ]);

        return $attendance->fresh();
    }

    /**
     * Resume a paused employee attendance record.
     *
     * @param Employee $employee The employee to resume
     *
     * @return StaffAttendance
     */
    public function resume(Employee $employee): StaffAttendance
    {
        $today = Carbon::today();
        $attendance = StaffAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->where('status', 'paused')
            ->first();

        if (! $attendance) {
            throw new \Exception('No se encontró un registro en pausa para hoy.');
        }

        $pauseMinutes = $attendance->pause_started_at->diffInMinutes(now());

        $attendance->update([
            'status' => 'inside',
            'pause_started_at' => null,
            'pause_minutes' => $attendance->pause_minutes + $pauseMinutes,
        ]);

        return $attendance->fresh();
    }

    /**
     * Get the active (non-completed) attendance record for an employee today.
     *
     * @param int $employeeId The employee ID
     *
     * @return StaffAttendance|null
     */
    public function getActiveStatus(int $employeeId): ?StaffAttendance
    {
        return StaffAttendance::where('employee_id', $employeeId)
            ->whereDate('date', Carbon::today())
            ->where('status', '!=', 'completed')
            ->first();
    }

    /**
     * Auto-close all active attendance records for today (end-of-day).
     *
     * @param User $registeredBy The user performing the mass checkout
     *
     * @return int Number of records updated
     */
    public function massCheckout(User $registeredBy): int
    {
        $count = StaffAttendance::whereDate('date', Carbon::today())
            ->where('status', 'inside')
            ->update([
                'status' => 'auto_closed',
                'exit_time' => now(),
            ]);

        return $count;
    }

    private function calculatePayableHours(Employee $employee, float $rawHours, int $lateMinutes): float
    {
        if ($employee->attendance_policy === 'hourly_professor') {
            return max(0, $rawHours - ($lateMinutes / 60));
        }

        return $rawHours;
    }
}
