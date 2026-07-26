<?php

namespace App\Shared\Policies;

use App\Shared\Models\Employee;
use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access']);
    }

    public function view(User $user, Employee $employee): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access']);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function update(User $user, Employee $employee): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function managePermissions(User $user): bool
    {
        return $user->isAdmin();
    }
}
