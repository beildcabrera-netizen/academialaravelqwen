<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GroupController extends Controller
{
    public function __construct(private GroupService $groupService) {}

    public function index(Request $request): JsonResponse
    {
        $groups = $this->groupService->getAll(
            $request->plan_id,
            $request->professor_id,
            $request->status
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
            'min_age' => 'nullable|integer|min:0|max:100',
            'max_age' => 'nullable|integer|min:0|max:100|gte:min_age',
            'max_capacity' => 'required|integer|min:1',
            'location' => 'nullable|string|max:255',
        ]);

        $group = $this->groupService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $group,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $group = $this->groupService->get($id);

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
            'min_age' => 'nullable|integer|min:0|max:100',
            'max_age' => 'nullable|integer|min:0|max:100',
            'max_capacity' => 'sometimes|integer|min:1',
            'location' => 'nullable|string|max:255',
        ]);

        $group = $this->groupService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->groupService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Grupo desactivado correctamente.',
        ]);
    }
}
