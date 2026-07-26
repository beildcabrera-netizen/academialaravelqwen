<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicPromotion;
use App\Academy\Models\AcademicPayment;
use App\Shared\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    /**
     * Get a paginated list of promotions with optional filters.
     *
     * @param bool|null $isActive Filter by active status
     * @param string|null $appliesTo Filter by target audience
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPromotions($isActive = null, $appliesTo = null)
    {
        $query = AcademicPromotion::query();

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        if ($appliesTo) {
            $query->where('applies_to', $appliesTo);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Get a single promotion by ID.
     *
     * @param int $id The promotion ID
     * @return AcademicPromotion
     */
    public function getPromotion(int $id): AcademicPromotion
    {
        return AcademicPromotion::findOrFail($id);
    }

    /**
     * Create a new promotion with code uniqueness and date validation.
     *
     * @param array $data Promotion data
     * @return AcademicPromotion
     */
    public function create(array $data): AcademicPromotion
    {
        if (! empty($data['code'])) {
            $exists = AcademicPromotion::where('code', $data['code'])->exists();
            if ($exists) {
                throw new \Exception("Ya existe una promocion con el codigo '{$data['code']}'.");
            }
        }

        if (Carbon::parse($data['valid_from'])->isAfter(Carbon::parse($data['valid_until']))) {
            throw new \Exception('La fecha de inicio debe ser anterior a la fecha de fin.');
        }

        return AcademicPromotion::create($data);
    }

    /**
     * Update an existing promotion with code uniqueness and date validation.
     *
     * @param int $id The promotion ID
     * @param array $data Updated promotion data
     * @return AcademicPromotion
     */
    public function update(int $id, array $data): AcademicPromotion
    {
        $promotion = AcademicPromotion::findOrFail($id);

        if (! empty($data['code']) && $data['code'] !== $promotion->code) {
            $exists = AcademicPromotion::where('code', $data['code'])->where('id', '!=', $id)->exists();
            if ($exists) {
                throw new \Exception("Ya existe una promocion con el codigo '{$data['code']}'.");
            }
        }

        if (isset($data['valid_from']) && isset($data['valid_until'])) {
            if (Carbon::parse($data['valid_from'])->isAfter(Carbon::parse($data['valid_until']))) {
                throw new \Exception('La fecha de inicio debe ser anterior a la fecha de fin.');
            }
        }

        $promotion->update($data);

        return $promotion->fresh();
    }

    /**
     * Delete a promotion that has not been used.
     *
     * @param int $id The promotion ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        $promotion = AcademicPromotion::findOrFail($id);

        if ($promotion->current_uses > 0) {
            throw new \Exception('No se puede eliminar una promocion que ya ha sido utilizada.');
        }

        return $promotion->delete();
    }

    /**
     * Validate whether a promotion can be applied to a specific student.
     *
     * @param int $promotionId The promotion ID
     * @param int $studentId The student ID
     * @return array{valid: bool, errors: string[], promotion: AcademicPromotion, student: Student}
     */
    public function validatePromotion(int $promotionId, int $studentId): array
    {
        $promotion = AcademicPromotion::findOrFail($promotionId);
        $student = Student::with('person')->findOrFail($studentId);

        $errors = [];
        $now = now();

        if (! $promotion->is_active) {
            $errors[] = 'La promocion no esta activa.';
        }

        if ($now->isBefore($promotion->valid_from)) {
            $errors[] = 'La promocion aun no esta vigente.';
        }

        if ($now->isAfter($promotion->valid_until)) {
            $errors[] = 'La promocion ha expirado.';
        }

        if ($promotion->max_uses !== null && $promotion->current_uses >= $promotion->max_uses) {
            $errors[] = 'La promocion ha alcanzado su limite de usos.';
        }

        if ($promotion->min_seniority_months !== null || $promotion->max_seniority_months !== null) {
            $seniorityMonths = $student->enrollment_date
                ? $student->enrollment_date->diffInMonths($now)
                : 0;

            if ($promotion->min_seniority_months !== null && $seniorityMonths < $promotion->min_seniority_months) {
                $errors[] = "Se requiere antiguedad minima de {$promotion->min_seniority_months} meses. Actual: {$seniorityMonths} meses.";
            }

            if ($promotion->max_seniority_months !== null && $seniorityMonths > $promotion->max_seniority_months) {
                $errors[] = "La antiguedad maxima permitida es {$promotion->max_seniority_months} meses. Actual: {$seniorityMonths} meses.";
            }
        }

        if ($promotion->conditions) {
            $conditions = $promotion->conditions;

            if (isset($conditions['bring_friend'])) {
                $friendCount = AcademicPayment::where('student_id', $studentId)
                    ->whereNotNull('promotion_id')
                    ->count();
                if ($friendCount < ($conditions['bring_friend']['min_referrals'] ?? 1)) {
                    $errors[] = 'El alumno no cumple con la condicion de referidos.';
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'promotion' => $promotion,
            'student' => $student,
        ];
    }

    /**
     * Apply a promotion to a payment, calculating and storing the discount.
     *
     * @param int $paymentId The payment ID
     * @param int $promotionId The promotion ID
     * @return AcademicPayment
     */
    public function applyPromotion(int $paymentId, int $promotionId): AcademicPayment
    {
        return DB::transaction(function () use ($paymentId, $promotionId) {
            $payment = AcademicPayment::findOrFail($paymentId);
            $promotion = AcademicPromotion::findOrFail($promotionId);

            if (! $promotion->isCurrentlyValid) {
                throw new \Exception('La promocion no esta vigente.');
            }

            $discountAmount = 0;
            if ($promotion->type === 'percentage') {
                $discountAmount = $payment->original_amount * ($promotion->value / 100);
            } else {
                $discountAmount = min($promotion->value, $payment->original_amount);
            }

            $finalAmount = $payment->original_amount - $discountAmount;

            $payment->update([
                'promotion_id' => $promotionId,
                'discount_amount' => round($discountAmount, 2),
                'amount' => round($finalAmount, 2),
            ]);

            $promotion->increment('current_uses');

            return $payment->fresh()->load(['student.person', 'promotion']);
        });
    }
}
