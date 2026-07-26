<?php

namespace App\Http\Controllers\Api;

use App\Academy\Services\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $promotionService) {}

    public function index(Request $request): JsonResponse
    {
        $promotions = $this->promotionService->getPromotions(
            $request->boolean('is_active'),
            $request->applies_to
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $promotions->items(),
                'current_page' => $promotions->currentPage(),
                'last_page' => $promotions->lastPage(),
                'per_page' => $promotions->perPage(),
                'total' => $promotions->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50|unique:academic_promotions,code',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0.01',
            'applies_to' => 'required|in:enrollment,plan,product',
            'valid_from' => 'required|date',
            'valid_until' => 'required|date|after_or_equal:valid_from',
            'max_uses' => 'nullable|integer|min:1',
            'min_seniority_months' => 'nullable|integer|min:0',
            'max_seniority_months' => 'nullable|integer|min:0|gte:min_seniority_months',
            'conditions' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $promotion = $this->promotionService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $promotion,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $promotion = $this->promotionService->getPromotion($id);

        return response()->json([
            'success' => true,
            'data' => $promotion,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'code' => 'nullable|string|max:50',
            'type' => 'sometimes|in:percentage,fixed',
            'value' => 'sometimes|numeric|min:0.01',
            'applies_to' => 'sometimes|in:enrollment,plan,product',
            'valid_from' => 'sometimes|date',
            'valid_until' => 'sometimes|date',
            'max_uses' => 'nullable|integer|min:1',
            'min_seniority_months' => 'nullable|integer|min:0',
            'max_seniority_months' => 'nullable|integer|min:0',
            'conditions' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $promotion = $this->promotionService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $promotion,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->promotionService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Promocion eliminada correctamente.',
        ]);
    }

    public function validate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'promotion_id' => 'required|integer|exists:academic_promotions,id',
            'student_id' => 'required|integer|exists:students,id',
        ]);

        $result = $this->promotionService->validatePromotion(
            $validated['promotion_id'],
            $validated['student_id']
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|integer|exists:academic_payments,id',
            'promotion_id' => 'required|integer|exists:academic_promotions,id',
        ]);

        $payment = $this->promotionService->applyPromotion(
            $validated['payment_id'],
            $validated['promotion_id']
        );

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }
}
