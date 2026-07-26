<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\StudentAttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StudentAttendanceController extends Controller
{
    public function __construct(private StudentAttendanceService $attendanceService) {}

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => 'required|string',
        ]);

        try {
            $result = $this->attendanceService->processScan($validated['barcode']);

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function studentHistory(int $studentId): JsonResponse
    {
        $history = $this->attendanceService->getStudentHistory(
            $studentId,
            request('page', 1),
            request('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $history->items(),
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    public function groupReport(Request $request, int $groupId): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $report = $this->attendanceService->getGroupReport(
            $groupId,
            $validated['date_from'],
            $validated['date_to']
        );

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    public function bulkClose(int $groupId): JsonResponse
    {
        $count = $this->attendanceService->bulkClose($groupId);

        return response()->json([
            'success' => true,
            'data' => ['closed_count' => $count],
        ]);
    }

    public function pending(): JsonResponse
    {
        $pending = $this->attendanceService->getPending();

        return response()->json([
            'success' => true,
            'data' => $pending,
        ]);
    }
}
