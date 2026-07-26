<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $employeeService) {}

    public function index(Request $request): JsonResponse
    {
        $employees = $this->employeeService->getEmployees(
            $request->search,
            $request->is_active,
            $request->salary_type,
            $request->attendance_required
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $employees->items(),
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'person.first_name' => 'required|string|max:100',
            'person.last_name' => 'required|string|max:100',
            'person.ci' => 'required|string|max:20',
            'person.born_date' => 'required|date',
            'person.phone' => 'nullable|string|max:20',
            'person.email' => 'nullable|email|max:255',
            'person.address' => 'nullable|string|max:255',
            'employment.attendance_required' => 'boolean',
            'employment.salary_type' => 'in:none,commission,hourly,fixed',
            'employment.payment_basis' => 'nullable|numeric',
            'employment.hourly_rate' => 'nullable|numeric',
            'employment.fixed_salary' => 'nullable|numeric',
            'employment.attendance_policy' => 'nullable|string',
            'employment.hire_date' => 'required|date',
            'user_account.create_login' => 'boolean',
            'user_account.email' => 'required_if:user_account.create_login,true|email',
            'user_account.password' => 'required_if:user_account.create_login,true|string|min:8',
            'user_account.role' => 'required_if:user_account.create_login,true|in:receptionist,professor_with_access,attendance_only',
            'user_account.can_login' => 'boolean',
        ]);

        $employee = $this->employeeService->create($validated, $request->user());

        return response()->json([
            'success' => true,
            'data' => $employee,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $employee = $this->employeeService->getEmployee($id);

        return response()->json([
            'success' => true,
            'data' => $employee,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'person.first_name' => 'sometimes|string|max:100',
            'person.last_name' => 'sometimes|string|max:100',
            'person.ci' => 'sometimes|string|max:20',
            'person.born_date' => 'sometimes|date',
            'person.phone' => 'nullable|string|max:20',
            'person.email' => 'nullable|email|max:255',
            'person.address' => 'nullable|string|max:255',
            'employment.attendance_required' => 'sometimes|boolean',
            'employment.salary_type' => 'sometimes|in:none,commission,hourly,fixed',
            'employment.payment_basis' => 'nullable|numeric',
            'employment.hourly_rate' => 'nullable|numeric',
            'employment.fixed_salary' => 'nullable|numeric',
            'employment.attendance_policy' => 'nullable|string',
            'employment.is_active' => 'sometimes|boolean',
        ]);

        $employee = $this->employeeService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $employee,
        ]);
    }

    public function permissions(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'can_force_close_cash' => 'sometimes|boolean',
            'can_approve_discounts' => 'sometimes|boolean',
        ]);

        $employee = $this->employeeService->updatePermissions($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $employee,
        ]);
    }
}
