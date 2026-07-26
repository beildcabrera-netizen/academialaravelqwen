<?php

namespace App\Shared\Policies;

use App\Shared\Models\CashSession;
use App\Shared\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashPolicy
{
    use HandlesAuthorization;

    public function openCash(User $user): bool
    {
        return in_array($user->role, ['admin', 'receptionist']);
    }

    public function closeCash(User $user, CashSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $session->user_id === $user->id;
    }

    public function forceCloseCash(User $user): bool
    {
        return $user->can_force_close_cash;
    }

    public function viewAllSessions(User $user): bool
    {
        return $user->isAdmin();
    }

    public function addMovement(User $user, CashSession $session): bool
    {
        return $session->status === 'open';
    }
}
