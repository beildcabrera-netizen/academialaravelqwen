<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Models\AcademicPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        $plans = AcademicPlan::where('is_active', true)
            ->withCount(['academicGroups as active_groups_count' => function ($q) {
                $q->where('status', 'active');
            }])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $plans->items(),
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'duration_months' => 'required|integer|min:1',
            'max_groups' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $plan = AcademicPlan::create($validated);

        return response()->json([
            'success' => true,
            'data' => $plan,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $plan = AcademicPlan::withCount('academicGroups')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:500',
            'price' => 'sometimes|numeric|min:0',
            'duration_months' => 'sometimes|integer|min:1',
            'max_groups' => 'nullable|integer|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        $plan = AcademicPlan::findOrFail($id);
        $plan->update($validated);

        return response()->json([
            'success' => true,
            'data' => $plan->fresh(),
        ]);
    }
}
