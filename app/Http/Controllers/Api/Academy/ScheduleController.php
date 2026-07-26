<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleService $scheduleService) {}

    public function index(Request $request): JsonResponse
    {
        $groups = $this->scheduleService->getGroups(
            $request->professor_id,
            $request->day_of_week,
            $request->age_range,
            $request->plan_id
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $groups->items(),
                'current_page' => $groups->currentPage(),
                'last_page' => $groups->lastPage(),
                'per_page' => $groups->perPage(),
                'total' => $groups->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'plan_id' => 'required|integer|exists:academic_plans,id',
            'professor_id' => 'required|integer|exists:employees,id',
            'day_of_week' => 'required|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'capacity' => 'required|integer|min:1',
            'tolerance_minutes' => 'nullable|integer|min:0',
        ]);

        $group = $this->scheduleService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $group,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $group = $this->scheduleService->getGroup($id);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'plan_id' => 'sometimes|integer|exists:academic_plans,id',
            'professor_id' => 'sometimes|integer|exists:employees,id',
            'day_of_week' => 'sometimes|integer|min:0|max:6',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i',
            'capacity' => 'sometimes|integer|min:1',
            'tolerance_minutes' => 'nullable|integer|min:0',
        ]);

        $group = $this->scheduleService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    public function students(int $id): JsonResponse
    {
        $students = $this->scheduleService->getGroupStudents($id);

        return response()->json([
            'success' => true,
            'data' => $students,
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,inactive',
        ]);

        $group = $this->scheduleService->updateStatus($id, $validated['status']);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    public function storeTeacherBlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'day_of_week' => 'required|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'group_id' => 'nullable|integer|exists:academic_groups,id',
        ]);

        $block = $this->scheduleService->storeTeacherBlock($validated);

        return response()->json([
            'success' => true,
            'data' => $block,
        ], 201);
    }

    public function updateTeacherBlock(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'sometimes|integer|exists:employees,id',
            'day_of_week' => 'sometimes|integer|min:0|max:6',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i',
            'group_id' => 'nullable|integer|exists:academic_groups,id',
        ]);

        $block = $this->scheduleService->updateTeacherBlock($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $block,
        ]);
    }

    public function deleteTeacherBlock(int $id): JsonResponse
    {
        $this->scheduleService->deleteTeacherBlock($id);

        return response()->json([
            'success' => true,
            'message' => 'Bloque horario eliminado.',
        ]);
    }

    public function teacherBlocks(Request $request, int $employeeId): JsonResponse
    {
        $blocks = $this->scheduleService->getTeacherBlocks(
            $employeeId,
            $request->integer('day_of_week')
        );

        return response()->json([
            'success' => true,
            'data' => $blocks,
        ]);
    }

    public function continuousShifts(Request $request, int $employeeId): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $shifts = $this->scheduleService->getContinuousShifts($employeeId, $validated['date']);

        return response()->json([
            'success' => true,
            'data' => $shifts,
        ]);
    }
}
