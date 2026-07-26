<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\EnrollmentWizardService;
use App\Academy\Services\PlanService;
use App\Academy\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EnrollmentWizardController extends Controller
{
    public function __construct(
        private EnrollmentWizardService $wizardService,
        private PlanService $planService,
        private GroupService $groupService
    ) {}

    public function getSteps(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->wizardService->getSteps(),
        ]);
    }

    public function getPlans(): JsonResponse
    {
        $plans = $this->planService->getAll();

        return response()->json([
            'success' => true,
            'data' => $plans->items(),
        ]);
    }

    public function getAvailableGroups(Request $request, int $planId): JsonResponse
    {
        $groups = $this->wizardService->getAvailableGroups(
            $planId,
            $request->student_id
        );

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    public function validateEnrollment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'group_id' => 'required|integer|exists:academic_groups,id',
        ]);

        $errors = $this->wizardService->validateEnrollment(
            $validated['student_id'],
            $validated['group_id']
        );

        return response()->json([
            'success' => empty($errors),
            'data' => [
                'valid' => empty($errors),
                'errors' => $errors,
            ],
        ]);
    }

    public function complete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'group_id' => 'required|integer|exists:academic_groups,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $result = $this->wizardService->completeEnrollment(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ], 201);
    }
}
