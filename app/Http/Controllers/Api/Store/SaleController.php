<?php

namespace App\Http\Controllers\Api\Store;

use App\Store\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SaleController extends Controller
{
    public function __construct(private SaleService $saleService) {}

    public function index(Request $request): JsonResponse
    {
        $sales = $this->saleService->getAll(
            $request->date_from,
            $request->date_to,
            $request->cashier_id,
            $request->payment_method
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $sales->items(),
                'current_page' => $sales->currentPage(),
                'last_page' => $sales->lastPage(),
                'per_page' => $sales->perPage(),
                'total' => $sales->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cash_session_id' => 'required|integer|exists:cash_sessions,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:store_products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer,card,mobile',
            'cash_received' => 'nullable|numeric|min:0',
            'reference_code' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ]);

        $sale = $this->saleService->create(
            $validated,
            $request->user()->id,
            $validated['cash_session_id']
        );

        return response()->json([
            'success' => true,
            'data' => $sale,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $sale = $this->saleService->get($id);

        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }

    public function void(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:10|max:500',
        ]);

        $sale = $this->saleService->voidSale(
            $id,
            $validated['reason'],
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }

    public function ticket(int $id): JsonResponse
    {
        $sale = $this->saleService->get($id)->load(['items.product', 'cashSession']);

        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }
}
