<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'nullable|integer|exists:students,id',
            'card_number' => 'nullable|string',
            'group_id' => 'required|integer|exists:academic_groups,id',
            'method' => 'nullable|in:barcode,manual',
        ]);

        $attendance = $this->attendanceService->scan(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $attendance->load(['student.person', 'group']),
        ], 201);
    }

    public function bulkClose(Request $request, int $groupId): JsonResponse
    {
        $count = $this->attendanceService->bulkClose($groupId, $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => ['closed_count' => $count],
        ]);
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

    public function pending(): JsonResponse
    {
        $pending = $this->attendanceService->getPending();

        return response()->json([
            'success' => true,
            'data' => $pending,
        ]);
    }
}
