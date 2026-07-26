<?php

namespace App\Academy\Policies;

use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendancePolicy
{
    use HandlesAuthorization;

    public function scan(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access', 'attendance_only']);
    }

    public function bulkClose(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access']);
    }

    public function viewReport(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access']);
    }
}
