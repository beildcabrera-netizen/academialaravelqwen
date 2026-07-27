<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicPayment;
use App\Academy\Models\AcademicPromotion;
use App\Shared\Models\CashSession;
use App\Shared\Models\CashMovement;
use App\Shared\Services\ReceiptService;
use Illuminate\Support\Facades\DB;
use Illuminate\Container\Container;

class PaymentService
{
    private ReceiptService $receiptService;

    /**
     * Initialize the PaymentService with a ReceiptService instance.
     */
    public function __construct()
    {
        $this->receiptService = Container::getInstance()->make(ReceiptService::class);
    }

    /**
     * Get a paginated list of payments with optional filters.
     *
     * @param int|null $studentId Filter by student ID
     * @param int|null $groupId Filter by academic group ID
     * @param string|null $dateFrom Filter by payment date from
     * @param string|null $dateTo Filter by payment date to
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPayments($studentId = null, $groupId = null, $dateFrom = null, $dateTo = null)
    {
        $query = AcademicPayment::with(['enrollment.student.person', 'enrollment.group', 'registeredBy.person', 'promotion']);

        if ($studentId) {
            $query->where('student_id', $studentId);
        }

        if ($groupId) {
            $query->where('academic_group_id', $groupId);
        }

        if ($dateFrom) {
            $query->whereDate('payment_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('payment_date', '<=', $dateTo);
        }

        return $query->orderByDesc('payment_date')->paginate(15);
    }

    /**
     * Create a payment with optional promotion discount and cash session recording.
     *
     * @param array $data Payment data including enrollment_id, amount, and payment_method
     * @param int $registeredBy The user ID registering the payment
     * @return AcademicPayment
     */
    public function createPayment(array $data, int $registeredBy): AcademicPayment
    {
        return DB::transaction(function () use ($data, $registeredBy) {
            $enrollment = AcademicEnrollment::with(['group.plan', 'student'])->findOrFail($data['enrollment_id']);

            $originalAmount = $data['amount'];
            $discountAmount = 0;
            $finalAmount = $originalAmount;

            if (! empty($data['promotion_id'])) {
                $promotion = AcademicPromotion::findOrFail($data['promotion_id']);
                $discountAmount = $originalAmount * ($promotion->value / 100);
                $finalAmount = $originalAmount - $discountAmount;

                $promotion->increment('current_uses');
            }

            $cashSession = CashSession::where('user_id', $registeredBy)
                ->where('status', 'open')
                ->first();

            if (! $cashSession) {
                throw new \Exception('No hay una sesión de caja abierta.');
            }

            $payment = AcademicPayment::create([
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'academic_group_id' => $enrollment->academic_group_id,
                'cash_session_id' => $cashSession->id,
                'amount' => $originalAmount,
                'original_amount' => $originalAmount,
                'discount_amount' => $discountAmount,
                'discount_percentage' => ! empty($data['promotion_id']) ? $data['discount_percentage'] ?? 0 : null,
                'final_amount' => $finalAmount,
                'payment_method' => $data['payment_method'],
                'reference_code' => $data['reference_code'] ?? null,
                'payment_date' => $data['payment_date'],
                'description' => $data['description'] ?? null,
                'promotion_id' => $data['promotion_id'] ?? null,
                'registered_by' => $registeredBy,
            ]);

            $receiptNumber = $this->receiptService->generateReceiptForPayment($payment->id);

            CashMovement::create([
                'cash_session_id' => $cashSession->id,
                'type' => 'income',
                'module' => 'academy',
                'amount' => $finalAmount,
                'description' => "Pago de matrícula - {$enrollment->student->person->first_name} {$enrollment->student->person->last_name}",
                'reference_type' => AcademicPayment::class,
                'reference_id' => $payment->id,
                'registered_by' => $registeredBy,
            ]);

            return $payment->load(['enrollment.student.person', 'enrollment.group', 'promotion']);
        });
    }

    /**
     * Apply a discount percentage to an existing payment.
     *
     * @param int $paymentId The payment ID
     * @param float $discountPercentage The discount percentage
     * @param string $reason Reason for the discount
     * @param string $approvedBy The user ID approving the discount
     * @return AcademicPayment
     */
    public function applyPromotion(int $paymentId, float $discountPercentage, string $reason, string $approvedBy): AcademicPayment
    {
        $payment = AcademicPayment::findOrFail($paymentId);

        $discountAmount = $payment->amount * ($discountPercentage / 100);
        $finalAmount = $payment->amount - $discountAmount;

        $payment->update([
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'final_amount' => $finalAmount,
            'promotion_reason' => $reason,
            'approved_by' => $approvedBy,
        ]);

        return $payment->fresh()->load(['enrollment.student.person', 'enrollment.group']);
    }

    /**
     * Get enrollments that are overdue (active but past their end date).
     *
     * @return \Illuminate\Support\Collection
     */
    public function getOverdue(): \Illuminate\Support\Collection
    {
        return AcademicEnrollment::with(['student.person', 'group', 'plan'])
            ->where('status', 'active')
            ->where('end_date', '<', now())
            ->get();
    }

    /**
     * Get payment receipt data with all related information.
     *
     * @param int $paymentId The payment ID
     * @return AcademicPayment
     */
    public function getReceipt(int $paymentId)
    {
        $payment = AcademicPayment::with([
            'enrollment.student.person',
            'enrollment.group',
            'enrollment.plan',
            'registeredBy.person',
            'promotion',
        ])->findOrFail($paymentId);

        return $payment;
    }
}
