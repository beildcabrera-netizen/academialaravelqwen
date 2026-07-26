<?php

namespace App\Shared\Services;

use App\Shared\Models\CashMovement;
use App\Shared\Models\CashSession;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class CashService
{
    /**
     * Open a new cash session for a user.
     *
     * @param User $user The user opening the session
     * @param float $openingAmount The initial cash amount
     * @param string $shift The shift identifier (e.g. 'morning', 'afternoon')
     *
     * @return CashSession
     */
    public function openSession(User $user, float $openingAmount, string $shift): CashSession
    {
        $existingOpen = CashSession::where('user_id', $user->id)->where('status', 'open')->first();
        if ($existingOpen) {
            throw new \Exception('Ya tiene una sesión de caja abierta. Debe cerrarla primero.');
        }

        return CashSession::create([
            'user_id' => $user->id,
            'shift' => $shift,
            'opening_amount' => $openingAmount,
            'status' => 'open',
            'opened_at' => now(),
        ]);
    }

    /**
     * Close a cash session and calculate any discrepancy.
     *
     * @param CashSession $session The session to close
     * @param float $closingAmount The declared closing cash amount
     * @param User $closedBy The user closing the session
     *
     * @return CashSession
     */
    public function closeSession(CashSession $session, float $closingAmount, User $closedBy): CashSession
    {
        return DB::transaction(function () use ($session, $closingAmount, $closedBy) {
            $expected = $this->calculateExpected($session);
            $discrepancy = $closingAmount - $expected;

            $session->update([
                'closing_amount' => $closingAmount,
                'status' => 'closed',
                'closed_at' => now(),
                'discrepancy_amount' => $discrepancy,
                'discrepancy_pending_review' => $discrepancy != 0,
            ]);

            if ($discrepancy != 0) {
                CashMovement::create([
                    'cash_session_id' => $session->id,
                    'type' => 'adjustment',
                    'module' => 'general',
                    'amount' => $discrepancy,
                    'description' => "Ajuste por discrepancia: {$discrepancy}",
                    'registered_by' => $closedBy->id,
                ]);
            }

            return $session->fresh();
        });
    }

    /**
     * Force-close a cash session with mandatory notes.
     *
     * @param CashSession $session The session to force-close
     * @param float $closingAmount The declared closing cash amount
     * @param User $forceClosedBy The user performing the force close
     * @param string $notes Reason for the force close (10-500 characters)
     *
     * @return CashSession
     */
    public function forceClose(CashSession $session, float $closingAmount, User $forceClosedBy, string $notes): CashSession
    {
        if (strlen($notes) < 10 || strlen($notes) > 500) {
            throw new \Exception('Las notas de cierre forzado deben tener entre 10 y 500 caracteres.');
        }

        return DB::transaction(function () use ($session, $closingAmount, $forceClosedBy, $notes) {
            $expected = $this->calculateExpected($session);
            $discrepancy = $closingAmount - $expected;

            $session->update([
                'closing_amount' => $closingAmount,
                'status' => 'closed',
                'closed_at' => now(),
                'discrepancy_amount' => $discrepancy,
                'discrepancy_pending_review' => true,
                'force_closed_by' => $forceClosedBy->id,
                'force_close_notes' => $notes,
            ]);

            return $session->fresh();
        });
    }

    /**
     * Calculate the expected cash amount for a session.
     *
     * @param CashSession $session The cash session to calculate
     *
     * @return float
     */
    public function calculateExpected(CashSession $session): float
    {
        $income = $session->movements()->where('type', 'income')->sum('amount');
        $expenses = $session->movements()->where('type', 'expense')->sum('amount');

        return $session->opening_amount + $income - $expenses;
    }

    /**
     * Get paginated cash sessions for a user with optional status filter.
     *
     * @param User $user The user whose sessions to retrieve
     * @param string|null $status Optional status filter ('open' or 'closed')
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getSessions(User $user, ?string $status = null)
    {
        $query = CashSession::with('user.person');

        if ($status) {
            $query->where('status', $status);
        }

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        return $query->orderByDesc('opened_at')->paginate(15);
    }

    /**
     * Get a single cash session with all related data.
     *
     * @param int $id The cash session ID
     *
     * @return CashSession
     */
    public function getSession(int $id): CashSession
    {
        return CashSession::with(['user.person', 'movements.registeredBy', 'movements.reference'])->findOrFail($id);
    }

    /**
     * Add a movement to an open cash session.
     *
     * @param CashSession $session The cash session to add the movement to
     * @param string $type Movement type ('income' or 'expense')
     * @param string $module The module the movement belongs to (e.g. 'academy', 'store', 'general')
     * @param float $amount The movement amount
     * @param string $description Description of the movement
     * @param User $registeredBy The user registering the movement
     *
     * @return CashMovement
     */
    public function addMovement(CashSession $session, string $type, string $module, float $amount, string $description, User $registeredBy): CashMovement
    {
        if ($session->status !== 'open') {
            throw new \Exception('La sesión de caja está cerrada.');
        }

        return CashMovement::create([
            'cash_session_id' => $session->id,
            'type' => $type,
            'module' => $module,
            'amount' => $amount,
            'description' => $description,
            'registered_by' => $registeredBy->id,
        ]);
    }
}
