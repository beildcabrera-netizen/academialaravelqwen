<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $this->profileService->getProfile($request->user());

        return response()->json([
            'success' => true,
            'data' => $profile,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'person.first_name' => 'sometimes|string|max:100',
            'person.last_name' => 'sometimes|string|max:100',
            'person.phone' => 'nullable|string|max:20',
            'person.email' => 'nullable|email|max:255',
            'person.address' => 'nullable|string|max:255',
            'email' => 'sometimes|email|max:255',
        ]);

        $profile = $this->profileService->updateProfile($request->user(), $validated);

        return response()->json([
            'success' => true,
            'data' => $profile,
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $this->profileService->changePassword(
            $request->user(),
            $validated['current_password'],
            $validated['new_password']
        );

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }

    public function attendance(Request $request): JsonResponse
    {
        $attendance = $this->profileService->getAttendance(
            $request->user(),
            $request->page ?? 1,
            $request->per_page ?? 15
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $attendance->items(),
                'current_page' => $attendance->currentPage(),
                'last_page' => $attendance->lastPage(),
                'per_page' => $attendance->perPage(),
                'total' => $attendance->total(),
            ],
        ]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $schedules = $this->profileService->getSchedules($request->user());

        return response()->json([
            'success' => true,
            'data' => $schedules,
        ]);
    }
}
