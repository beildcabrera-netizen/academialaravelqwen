<?php

namespace App\Academy\Services;

use App\Shared\Models\PayrollRecord;
use App\Shared\Models\StaffAttendance;
use App\Shared\Models\Employee;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollService
{
    /**
     * Get a paginated list of payroll records with optional filters.
     *
     * @param int|null $employeeId Filter by employee ID
     * @param string|null $status Filter by status
     * @param string|null $dateFrom Filter by period start date
     * @param string|null $dateTo Filter by period end date
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getRecords($employeeId = null, $status = null, $dateFrom = null, $dateTo = null)
    {
        $query = PayrollRecord::with(['employee.person', 'registeredBy.person']);

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->where('period_start', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->where('period_end', '<=', $dateTo);
        }

        return $query->orderByDesc('period_start')->paginate(15);
    }

    /**
     * Generate a payroll record from attendance data for a given period.
     *
     * @param array $data Payroll generation data including employee_id, period_start, and period_end
     * @param int $registeredBy The user ID registering the record
     * @return PayrollRecord
     */
    public function generate(array $data, int $registeredBy): PayrollRecord
    {
        return DB::transaction(function () use ($data, $registeredBy) {
            $employee = Employee::findOrFail($data['employee_id']);
            $periodStart = Carbon::parse($data['period_start']);
            $periodEnd = Carbon::parse($data['period_end']);

            $attendances = StaffAttendance::where('employee_id', $employee->id)
                ->whereDate('date', '>=', $periodStart)
                ->whereDate('date', '<=', $periodEnd)
                ->where('status', 'completed')
                ->get();

            $rawHours = (float) $attendances->sum('raw_hours');
            $payableHours = (float) $attendances->sum('payable_hours');

            $suggestedAmount = $this->calculateSuggestedAmount($employee, $payableHours);

            $record = PayrollRecord::create([
                'employee_id' => $employee->id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'raw_hours' => round($rawHours, 2),
                'payable_hours' => round($payableHours, 2),
                'hourly_rate_snapshot' => $employee->hourly_rate,
                'fixed_salary_snapshot' => $employee->fixed_salary,
                'salary_type_snapshot' => $employee->salary_type,
                'attendance_policy_snapshot' => $employee->attendance_policy,
                'suggested_amount' => round($suggestedAmount, 2),
                'paid_amount' => round($suggestedAmount, 2),
                'status' => 'draft',
                'registered_by' => $registeredBy,
            ]);

            return $record->load(['employee.person', 'registeredBy.person']);
        });
    }

    /**
     * Calculate a suggested payroll amount without saving a record.
     *
     * @param string $employeeId The employee ID
     * @param string $periodStart Period start date (Y-m-d)
     * @param string $periodEnd Period end date (Y-m-d)
     * @return array Payroll calculation breakdown
     */
    public function calculateSuggested(string $employeeId, string $periodStart, string $periodEnd): array
    {
        $employee = Employee::findOrFail($employeeId);
        $start = Carbon::parse($periodStart);
        $end = Carbon::parse($periodEnd);

        $attendances = StaffAttendance::where('employee_id', $employee->id)
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->where('status', 'completed')
            ->get();

        $rawHours = (float) $attendances->sum('raw_hours');
        $payableHours = $this->calculatePayableHours($employee, $attendances);
        $suggestedAmount = $this->calculateSuggestedAmount($employee, $payableHours);

        return [
            'employee_id' => $employee->id,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'raw_hours' => round($rawHours, 2),
            'payable_hours' => round($payableHours, 2),
            'hourly_rate' => $employee->hourly_rate,
            'fixed_salary' => $employee->fixed_salary,
            'attendance_policy' => $employee->attendance_policy,
            'salary_type' => $employee->salary_type,
            'suggested_amount' => round($suggestedAmount, 2),
        ];
    }

    /**
     * Register payment for a payroll record, marking it as paid.
     *
     * @param array $data Payment data including employee_id, record_id, and paid_amount
     * @return PayrollRecord
     */
    public function registerPayment(array $data): PayrollRecord
    {
        return DB::transaction(function () use ($data) {
            $employee = Employee::findOrFail($data['employee_id']);

            $record = PayrollRecord::findOrFail($data['record_id']);

            $record->update([
                'paid_amount' => $data['paid_amount'],
                'payment_method' => $data['payment_method'] ?? null,
                'justification' => $data['justification'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'paid',
            ]);

            return $record->fresh()->load(['employee.person', 'registeredBy.person']);
        });
    }

    /**
     * Approve a draft payroll record.
     *
     * @param int $recordId The payroll record ID
     * @return PayrollRecord
     */
    public function approve(int $recordId): PayrollRecord
    {
        $record = PayrollRecord::findOrFail($recordId);

        if ($record->status !== 'draft') {
            throw new \Exception('Solo se pueden aprobar registros en estado borrador.');
        }

        $record->update(['status' => 'approved']);

        return $record->fresh()->load(['employee.person', 'registeredBy.person']);
    }

    private function calculatePayableHours(Employee $employee, $attendances): float
    {
        $totalPayable = 0;

        foreach ($attendances as $attendance) {
            $rawHours = (float) $attendance->raw_hours;
            $lateMinutes = (int) $attendance->late_minutes;

            if ($employee->attendance_policy === 'hourly_professor') {
                $payable = max(0, $rawHours - ($lateMinutes / 60));
            } else {
                $payable = $rawHours;
            }

            $totalPayable += $payable;
        }

        return $totalPayable;
    }

    private function calculateSuggestedAmount(Employee $employee, float $payableHours): float
    {
        if ($employee->salary_type === 'hourly' && $employee->hourly_rate) {
            return $payableHours * (float) $employee->hourly_rate;
        }

        if (in_array($employee->salary_type, ['monthly', 'weekly', 'biweekly', 'daily']) && $employee->fixed_salary) {
            $periodDays = $this->getPeriodDays($employee);
            if ($periodDays > 0) {
                $dailyRate = (float) $employee->fixed_salary / $periodDays;
                $hoursPerDay = 8;
                $hourlyRate = $dailyRate / $hoursPerDay;
                return $payableHours * $hourlyRate;
            }
        }

        return 0;
    }

    private function getPeriodDays(Employee $employee): int
    {
        return match ($employee->salary_type) {
            'monthly' => 30,
            'biweekly' => 15,
            'weekly' => 7,
            'daily' => 1,
            default => 30,
        };
    }
}
