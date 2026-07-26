<?php

namespace App\Shared\Services;

use App\Shared\Models\CashMovement;
use App\Shared\Models\CashSession;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class CashMovementService
{
    /**
     * Get cash movements for a session filtered by module.
     *
     * @param int $sessionId The cash session ID
     * @param string $module The module to filter by (e.g. 'academy', 'store', 'general')
     *
     * @return \Illuminate\Support\Collection
     */
    public function getByModule(int $sessionId, string $module): \Illuminate\Support\Collection
    {
        return CashMovement::where('cash_session_id', $sessionId)
            ->where('module', $module)
            ->with('registeredBy.person')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get a summary of cash movements grouped by module.
     *
     * @param int $sessionId The cash session ID
     *
     * @return array
     */
    public function getSummary(int $sessionId): array
    {
        $movements = CashMovement::where('cash_session_id', $sessionId)->get();

        $academyIncome = $movements->where('module', 'academy')->where('type', 'income')->sum('amount');
        $academyExpenses = $movements->where('module', 'academy')->where('type', 'expense')->sum('amount');
        $storeIncome = $movements->where('module', 'store')->where('type', 'income')->sum('amount');
        $storeExpenses = $movements->where('module', 'store')->where('type', 'expense')->sum('amount');
        $generalIncome = $movements->where('module', 'general')->where('type', 'income')->sum('amount');
        $generalExpenses = $movements->where('module', 'general')->where('type', 'expense')->sum('amount');

        return [
            'academy' => [
                'income' => $academyIncome,
                'expenses' => $academyExpenses,
                'net' => $academyIncome - $academyExpenses,
            ],
            'store' => [
                'income' => $storeIncome,
                'expenses' => $storeExpenses,
                'net' => $storeIncome - $storeExpenses,
            ],
            'general' => [
                'income' => $generalIncome,
                'expenses' => $generalExpenses,
                'net' => $generalIncome - $generalExpenses,
            ],
            'total_income' => $academyIncome + $storeIncome + $generalIncome,
            'total_expenses' => $academyExpenses + $storeExpenses + $generalExpenses,
            'total_net' => ($academyIncome + $storeIncome + $generalIncome) - ($academyExpenses + $storeExpenses + $generalExpenses),
        ];
    }
}
