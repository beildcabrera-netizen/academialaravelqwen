<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\CreditAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CreditAdjustmentController extends Controller
{
    public function __construct(private CreditAdjustmentService $creditService) {}

    public function index(Request $request): JsonResponse
    {
        $adjustments = $this->creditService->getAdjustments(
            $request->student_id
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $adjustments->items(),
                'current_page' => $adjustments->currentPage(),
                'last_page' => $adjustments->lastPage(),
                'per_page' => $adjustments->perPage(),
                'total' => $adjustments->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'amount' => 'required|numeric',
            'reason' => 'required|string|max:500',
            'applied_to_payment_id' => 'nullable|integer|exists:academic_payments,id',
        ]);

        $adjustment = $this->creditService->create(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $adjustment,
        ], 201);
    }

    public function balance(int $studentId): JsonResponse
    {
        $balance = $this->creditService->getBalance($studentId);

        return response()->json([
            'success' => true,
            'data' => ['balance' => $balance],
        ]);
    }
}
