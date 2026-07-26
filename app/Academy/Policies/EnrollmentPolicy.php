<?php

namespace App\Academy\Policies;

use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EnrollmentPolicy
{
    use HandlesAuthorization;

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function freeze(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function transfer(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }
}
