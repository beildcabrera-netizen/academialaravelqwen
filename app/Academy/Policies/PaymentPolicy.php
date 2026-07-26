<?php

namespace App\Academy\Policies;

use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function view(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist', 'professor_with_access']);
    }

    public function applyPromotion(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }
}
