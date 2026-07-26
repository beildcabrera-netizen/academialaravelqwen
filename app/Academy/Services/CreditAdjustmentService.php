<?php

namespace App\Academy\Services;

use App\Shared\Models\Student;
use App\Academy\Models\AcademicPayment;
use App\Shared\Models\CreditAdjustment;
use Illuminate\Support\Facades\DB;

class CreditAdjustmentService
{
    /**
     * Get a paginated list of credit adjustments, optionally filtered by student.
     *
     * @param int|null $studentId Filter by student ID
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAdjustments($studentId = null)
    {
        $query = CreditAdjustment::with(['student.person', 'registeredBy.person', 'appliedToPayment']);

        if ($studentId) {
            $query->where('student_id', $studentId);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Create a credit adjustment for a student.
     *
     * @param array $data Adjustment data including student_id, amount, and reason
     * @param int $registeredBy The user ID registering the adjustment
     * @return CreditAdjustment
     */
    public function create(array $data, int $registeredBy): CreditAdjustment
    {
        return DB::transaction(function () use ($data, $registeredBy) {
            $student = Student::findOrFail($data['student_id']);

            $adjustment = CreditAdjustment::create([
                'student_id' => $student->id,
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'applied_to_payment_id' => $data['applied_to_payment_id'] ?? null,
                'registered_by' => $registeredBy,
            ]);

            return $adjustment->load(['student.person', 'registeredBy.person']);
        });
    }

    /**
     * Get the current credit balance for a student.
     *
     * @param int $studentId The student ID
     * @return float
     */
    public function getBalance(int $studentId): float
    {
        $adjustments = CreditAdjustment::where('student_id', $studentId)->sum('amount');
        $payments = AcademicPayment::where('student_id', $studentId)->sum('final_amount');

        return $adjustments - $payments;
    }
}
