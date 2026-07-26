<?php

namespace App\Store\Policies;

use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SalePolicy
{
    use HandlesAuthorization;

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function view(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }
}
