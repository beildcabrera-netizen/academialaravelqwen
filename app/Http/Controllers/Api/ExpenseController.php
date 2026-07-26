<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ExpenseController extends Controller
{
    public function __construct(
        private ExpenseService $expenseService
    ) {}

    /**
     * List expenses for a module (academy or store).
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => 'required|in:academy,store',
            'category' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $expenses = $this->expenseService->list(
            $validated['module'],
            $validated['category'] ?? null,
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $expenses,
        ]);
    }

    /**
     * Create a new expense.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => 'required|in:academy,store',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:500',
            'receipt_number' => 'nullable|string|max:50',
            'cash_session_id' => 'required|exists:cash_sessions,id',
        ]);

        $validated['registered_by'] = $request->user()->id;

        $expense = $this->expenseService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $expense,
        ], 201);
    }

    /**
     * Get expense summary by category for a module.
     */
    public function summary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'module' => 'required|in:academy,store',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $summary = $this->expenseService->summaryByCategory(
            $validated['module'],
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
