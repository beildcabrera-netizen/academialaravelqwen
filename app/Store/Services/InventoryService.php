<?php

namespace App\Store\Services;

use App\Store\Models\StoreProduct;
use App\Store\Models\StoreInventoryMovement;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Retrieve paginated inventory movements with optional filters.
     *
     * @param int|null $productId Filter by product ID.
     * @param string|null $type Filter by movement type.
     * @param string|null $dateFrom Filter movements on or after this date.
     * @param string|null $dateTo Filter movements on or before this date.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getMovements($productId = null, $type = null, $dateFrom = null, $dateTo = null)
    {
        $query = StoreInventoryMovement::with(['product', 'reference']);

        if ($productId) {
            $query->where('product_id', $productId);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Adjust stock quantity for a product and record the inventory movement.
     *
     * @param int $productId The product to adjust.
     * @param string $type Movement type (adjustment_increase or adjustment_decrease).
     * @param int $quantity The quantity to adjust.
     * @param float $unitCost The unit cost of the adjustment.
     * @param string $notes Notes for the adjustment.
     * @param int $adjustedBy The user performing the adjustment.
     * @return StoreInventoryMovement
     */
    public function adjust(int $productId, string $type, int $quantity, float $unitCost, string $notes, int $adjustedBy): StoreInventoryMovement
    {
        $product = StoreProduct::findOrFail($productId);

        return DB::transaction(function () use ($product, $type, $quantity, $unitCost, $notes, $adjustedBy) {
            $totalCost = $unitCost * abs($quantity);

            if ($type === 'adjustment_increase') {
                $product->increment('stock_quantity', $quantity);
            } elseif ($type === 'adjustment_decrease') {
                if ($product->stock_quantity < $quantity) {
                    throw new \Exception("Stock insuficiente. Disponible: {$product->stock_quantity}");
                }
                $product->decrement('stock_quantity', $quantity);
            }

            return StoreInventoryMovement::create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'notes' => $notes,
                'adjusted_by' => $adjustedBy,
            ]);
        });
    }

    /**
     * Calculate the total stock value of all active products.
     *
     * @return float
     */
    public function getStockValue(): float
    {
        return StoreProduct::where('is_active', true)
            ->sum(DB::raw('stock_quantity * cost_price'));
    }

    /**
     * Get stock quantities and values grouped by category.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getStockByCategory()
    {
        return StoreProduct::select('category_id', DB::raw('SUM(stock_quantity) as total_stock'), DB::raw('SUM(stock_quantity * cost_price) as total_value'))
            ->where('is_active', true)
            ->groupBy('category_id')
            ->with('category')
            ->get();
    }
}
