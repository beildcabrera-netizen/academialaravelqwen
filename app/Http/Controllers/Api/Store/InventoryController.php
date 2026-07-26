<?php

namespace App\Http\Controllers\Api\Store;

use App\Store\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(Request $request): JsonResponse
    {
        $movements = $this->inventoryService->getMovements(
            $request->product_id,
            $request->type,
            $request->date_from,
            $request->date_to
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $movements->items(),
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
            ],
        ]);
    }

    public function adjust(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:store_products,id',
            'type' => 'required|in:adjustment_increase,adjustment_decrease',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'notes' => 'required|string|max:500',
        ]);

        $movement = $this->inventoryService->adjust(
            $validated['product_id'],
            $validated['type'],
            $validated['quantity'],
            $validated['unit_cost'],
            $validated['notes'],
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $movement,
        ], 201);
    }

    public function stockValue(): JsonResponse
    {
        $value = $this->inventoryService->getStockValue();

        return response()->json([
            'success' => true,
            'data' => ['total_stock_value' => $value],
        ]);
    }

    public function stockByCategory(): JsonResponse
    {
        $stock = $this->inventoryService->getStockByCategory();

        return response()->json([
            'success' => true,
            'data' => $stock,
        ]);
    }
}
