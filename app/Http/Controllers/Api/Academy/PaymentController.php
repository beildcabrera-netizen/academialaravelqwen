<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function index(Request $request): JsonResponse
    {
        $payments = $this->paymentService->getPayments(
            $request->student_id,
            $request->group_id,
            $request->date_from,
            $request->date_to
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $payments->items(),
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enrollment_id' => 'required|integer|exists:academic_enrollments,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,transfer,card,mobile',
            'reference_code' => 'nullable|string|max:100',
            'payment_date' => 'required|date',
            'description' => 'nullable|string|max:255',
            'promotion_id' => 'nullable|integer|exists:academic_promotions,id',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $payment = $this->paymentService->createPayment(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $payment,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $payment = $this->paymentService->getReceipt($id);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    public function applyPromotion(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'discount_percentage' => 'required|numeric|min:1|max:100',
            'reason' => 'required|string|max:500',
        ]);

        $payment = $this->paymentService->applyPromotion(
            $id,
            $validated['discount_percentage'],
            $validated['reason'],
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    public function overdue(): JsonResponse
    {
        $overdue = $this->paymentService->getOverdue();

        return response()->json([
            'success' => true,
            'data' => $overdue,
        ]);
    }

    public function receipt(int $id): JsonResponse
    {
        $payment = $this->paymentService->getReceipt($id);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }
}
