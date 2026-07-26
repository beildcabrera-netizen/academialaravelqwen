<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingController extends Controller
{
    public function __construct(private SettingService $settingService) {}

    public function index(Request $request): JsonResponse
    {
        $settings = $request->group
            ? $this->settingService->getSettingsByGroup($request->group)
            : $this->settingService->getAllSettings();

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'required|string',
        ]);

        $this->settingService->updateSettings(
            collect($validated['settings'])->pluck('value', 'key')->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Configuraciones actualizadas correctamente.',
        ]);
    }
}
