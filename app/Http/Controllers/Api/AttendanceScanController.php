<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\StaffAttendanceService;
use App\Shared\Models\Employee;
use App\Academy\Services\StudentAttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AttendanceScanController extends Controller
{
    public function __construct(
        private StaffAttendanceService $staffAttendanceService,
        private StudentAttendanceService $studentAttendanceService
    ) {}

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => 'required|string',
        ]);

        $barcode = $validated['barcode'];

        $employee = Employee::whereHas('person', function ($q) use ($barcode) {
            $q->where('ci', $barcode);
        })->first();

        if ($employee) {
            try {
                $attendance = $this->staffAttendanceService->checkIn($employee, $request->user(), 'barcode');

                return response()->json([
                    'success' => true,
                    'data' => [
                        'type' => 'employee',
                        'employee' => $employee->load('person'),
                        'attendance' => $attendance,
                        'message' => "Entrada registrada para {$employee->person->first_name} {$employee->person->last_name}",
                    ],
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        try {
            $result = $this->studentAttendanceService->processScan($barcode);

            return response()->json([
                'success' => true,
                'data' => array_merge(['type' => 'student'], $result),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
