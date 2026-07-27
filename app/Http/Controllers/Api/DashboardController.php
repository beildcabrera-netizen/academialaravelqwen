<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getStats(),
        ]);
    }

    public function birthdays(Request $request): JsonResponse
    {
        $daysAhead = (int) $request->get('days', 7);

        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getBirthdays($daysAhead),
        ]);
    }

    public function expirations(Request $request): JsonResponse
    {
        $daysAhead = (int) $request->get('days', 30);

        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getExpirations($daysAhead),
        ]);
    }

    public function employeesInside(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getEmployeesInside(),
        ]);
    }

    public function pendingDiscrepancies(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getPendingDiscrepancies(),
        ]);
    }

    public function forceClosedSessions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getForceClosedSessions(),
        ]);
    }

    public function pendingPayments(Request $request): JsonResponse
    {
        $daysAhead = (int) $request->get('days', 7);

        return response()->json([
            'success' => true,
            'data' => $this->dashboardService->getPendingPayments($daysAhead),
        ]);
    }

    public function whatsappUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:birthday,expiration,payment_reminder,general',
            'person_id' => 'required|integer|exists:people,id',
            'template_id' => 'nullable|integer|exists:reminder_messages,id',
        ]);

        $url = $this->dashboardService->getWhatsAppUrl(
            $validated['type'],
            $validated['person_id'],
            $validated['template_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => ['url' => $url],
        ]);
    }
}
