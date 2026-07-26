<?php

namespace App\Http\Controllers\Api\Store;

use App\Store\Services\PurchaseOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->getAll(
            $request->supplier_id,
            $request->status,
            $request->date_from,
            $request->date_to
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $orders->items(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|integer|exists:store_suppliers,id',
            'order_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after_or_equal:order_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:store_products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $order = $this->orderService->create(
            $validated,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $order,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->get($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    public function receive(int $id, Request $request): JsonResponse
    {
        $order = $this->orderService->receive(
            $id,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    public function cancel(int $id): JsonResponse
    {
        $order = $this->orderService->cancel($id);

        return response()->json([
            'success' => true,
            'data' => $order,
            'message' => 'Orden cancelada correctamente.',
        ]);
    }
}
