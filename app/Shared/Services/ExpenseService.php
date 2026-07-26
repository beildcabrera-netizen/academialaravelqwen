<?php

namespace App\Shared\Services;

use App\Shared\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    /**
     * List expenses with optional filters for category and date range.
     *
     * @param string $module The module to filter expenses by (e.g. 'academy', 'store')
     * @param string|null $category Optional category filter
     * @param string|null $startDate Optional start date filter (Y-m-d)
     * @param string|null $endDate Optional end date filter (Y-m-d)
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function list(string $module, ?string $category = null, ?string $startDate = null, ?string $endDate = null)
    {
        $query = Expense::where('module', $module)
            ->with('registeredBy.person');

        if ($category) {
            $query->where('category', $category);
        }
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * Register a new expense linked to an open cash session.
     *
     * @param array $data The expense attributes
     *
     * @return Expense
     */
    public function create(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            return Expense::create($data);
        });
    }

    /**
     * Get expenses grouped by category for a module and date range.
     *
     * @param string $module The module to filter by
     * @param string|null $startDate Optional start date filter (Y-m-d)
     * @param string|null $endDate Optional end date filter (Y-m-d)
     *
     * @return array
     */
    public function summaryByCategory(string $module, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = Expense::where('module', $module);

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        return $query->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->get()
            ->pluck('total', 'category')
            ->toArray();
    }
}
