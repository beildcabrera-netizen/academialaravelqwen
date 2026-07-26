<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\StaffAttendanceService;
use App\Shared\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StaffAttendanceController extends Controller
{
    public function __construct(private StaffAttendanceService $attendanceService) {}

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'method' => 'nullable|in:barcode,manual',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $attendance = $this->attendanceService->checkIn(
            $employee,
            $request->user(),
            $validated['method'] ?? 'barcode'
        );

        return response()->json([
            'success' => true,
            'data' => $attendance->load('employee.person'),
        ], 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $attendance = $this->attendanceService->checkOut($employee, $request->user());

        return response()->json([
            'success' => true,
            'data' => $attendance->load('employee.person'),
        ]);
    }

    public function pause(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $attendance = $this->attendanceService->pause($employee);

        return response()->json([
            'success' => true,
            'data' => $attendance,
        ]);
    }

    public function resume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $attendance = $this->attendanceService->resume($employee);

        return response()->json([
            'success' => true,
            'data' => $attendance,
        ]);
    }

    public function activeStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
        ]);

        $attendance = $this->attendanceService->getActiveStatus($validated['employee_id']);

        return response()->json([
            'success' => true,
            'data' => $attendance,
        ]);
    }

    public function massCheckout(Request $request): JsonResponse
    {
        $count = $this->attendanceService->massCheckout($request->user());

        return response()->json([
            'success' => true,
            'data' => ['checked_out_count' => $count],
        ]);
    }
}
