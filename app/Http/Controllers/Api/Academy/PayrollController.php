<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $payrollService) {}

    public function index(Request $request): JsonResponse
    {
        $records = $this->payrollService->getRecords(
            $request->employee_id,
            $request->status,
            $request->date_from,
            $request->date_to
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $records->items(),
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after:period_start',
        ]);

        $record = $this->payrollService->generate(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $record,
        ], 201);
    }

    public function approve(int $id): JsonResponse
    {
        $record = $this->payrollService->approve($id);

        return response()->json([
            'success' => true,
            'data' => $record,
        ]);
    }
}
