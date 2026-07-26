<?php

namespace App\Shared\Services;

use App\Shared\Models\Employee;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    /**
     * Get paginated employees with optional filters.
     *
     * @param string|null $search Search by name or CI
     * @param bool|null $isActive Filter by active status
     * @param string|null $salaryType Filter by salary type
     * @param bool|null $attendanceRequired Filter by attendance requirement
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getEmployees($search = null, $isActive = null, $salaryType = null, $attendanceRequired = null)
    {
        $query = Employee::with(['person', 'user']);

        if ($search) {
            $query->whereHas('person', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('ci', 'like', "%{$search}%");
            });
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        if ($salaryType) {
            $query->where('salary_type', $salaryType);
        }

        if ($attendanceRequired !== null) {
            $query->where('attendance_required', $attendanceRequired);
        }

        return $query->orderBy('id', 'desc')->paginate(15);
    }

    /**
     * Get a single employee with related data.
     *
     * @param int $id The employee ID
     *
     * @return Employee
     */
    public function getEmployee(int $id): Employee
    {
        return Employee::with(['person', 'user', 'teacherSchedules.group'])->findOrFail($id);
    }

    /**
     * Create a new employee with person and optional user account.
     *
     * @param array $data Employee data including 'person', 'employment', and optional 'user_account'
     * @param User $creator The user creating the employee
     *
     * @return Employee
     */
    public function create(array $data, User $creator): Employee
    {
        return DB::transaction(function () use ($data, $creator) {
            $person = \App\Shared\Models\Person::create($data['person']);

            $employee = Employee::create([
                'person_id' => $person->id,
                'attendance_required' => $data['employment']['attendance_required'] ?? false,
                'salary_type' => $data['employment']['salary_type'] ?? 'none',
                'payment_basis' => $data['employment']['payment_basis'] ?? null,
                'hourly_rate' => $data['employment']['hourly_rate'] ?? null,
                'fixed_salary' => $data['employment']['fixed_salary'] ?? null,
                'attendance_policy' => $data['employment']['attendance_policy'] ?? null,
                'hire_date' => $data['employment']['hire_date'],
            ]);

            if (! empty($data['user_account']['create_login'])) {
                $user = User::create([
                    'person_id' => $person->id,
                    'email' => $data['user_account']['email'],
                    'password' => bcrypt($data['user_account']['password']),
                    'role' => $data['user_account']['role'],
                    'can_login' => $data['user_account']['can_login'] ?? true,
                ]);

                $employee->update(['user_id' => $user->id]);
            }

            return $employee->load(['person', 'user']);
        });
    }

    /**
     * Update an existing employee and their person data.
     *
     * @param int $id The employee ID
     * @param array $data Updated employee data
     *
     * @return Employee
     */
    public function update(int $id, array $data): Employee
    {
        $employee = Employee::findOrFail($id);

        DB::transaction(function () use ($employee, $data) {
            if (! empty($data['person'])) {
                $employee->person->update($data['person']);
            }

            $employee->update([
                'attendance_required' => $data['employment']['attendance_required'] ?? $employee->attendance_required,
                'salary_type' => $data['employment']['salary_type'] ?? $employee->salary_type,
                'payment_basis' => $data['employment']['payment_basis'] ?? $employee->payment_basis,
                'hourly_rate' => $data['employment']['hourly_rate'] ?? $employee->hourly_rate,
                'fixed_salary' => $data['employment']['fixed_salary'] ?? $employee->fixed_salary,
                'attendance_policy' => $data['employment']['attendance_policy'] ?? $employee->attendance_policy,
                'is_active' => $data['employment']['is_active'] ?? $employee->is_active,
            ]);
        });

        return $employee->fresh()->load(['person', 'user']);
    }

    /**
     * Update special permissions for an employee's user account.
     *
     * @param int $id The employee ID
     * @param array $permissions Permissions to update (e.g. 'can_force_close_cash', 'can_approve_discounts')
     *
     * @return Employee
     */
    public function updatePermissions(int $id, array $permissions): Employee
    {
        $employee = Employee::findOrFail($id);

        if (! $employee->user_id) {
            throw new \Exception('Este empleado no tiene cuenta de usuario.');
        }

        $employee->user->update([
            'can_force_close_cash' => $permissions['can_force_close_cash'] ?? false,
            'can_approve_discounts' => $permissions['can_approve_discounts'] ?? false,
        ]);

        return $employee->fresh()->load(['person', 'user']);
    }
}
