<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentService $enrollmentService) {}

    public function index(Request $request): JsonResponse
    {
        $enrollments = $this->enrollmentService->getEnrollments(
            $request->student_id,
            $request->group_id,
            $request->status
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $enrollments->items(),
                'current_page' => $enrollments->currentPage(),
                'last_page' => $enrollments->lastPage(),
                'per_page' => $enrollments->perPage(),
                'total' => $enrollments->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'academic_group_id' => 'required|integer|exists:academic_groups,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $enrollment = $this->enrollmentService->enroll(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $enrollment,
        ], 201);
    }

    public function freeze(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'freeze_from' => 'required|date',
            'freeze_until' => 'required|date|after:freeze_from',
        ]);

        $enrollment = $this->enrollmentService->freeze(
            $id,
            $validated['reason'],
            $validated['freeze_from'],
            $validated['freeze_until']
        );

        return response()->json([
            'success' => true,
            'data' => $enrollment,
        ]);
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'new_group_id' => 'required|integer|exists:academic_groups,id',
            'transfer_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $enrollment = $this->enrollmentService->transfer(
            $id,
            $validated['new_group_id'],
            $validated['transfer_date'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $enrollment,
        ]);
    }
}
