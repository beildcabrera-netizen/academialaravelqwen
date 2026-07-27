<?php

namespace App\Http\Controllers\Api\Store;

use App\Store\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->getAll(
            $request->search,
            $request->category_id,
            $request->supplier_id,
            $request->is_active,
            $request->low_stock
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $products->items(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:store_products,code',
            'sku' => 'nullable|string|max:50|unique:store_products,sku',
            'barcode' => 'nullable|string|max:50|unique:store_products,barcode',
            'category_id' => 'required|integer|exists:store_categories,id',
            'supplier_id' => 'nullable|integer|exists:store_suppliers,id',
            'description' => 'nullable|string|max:500',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0|gte:cost_price',
            'min_stock_level' => 'nullable|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:1',
            'unit' => 'nullable|string|max:20',
            'has_variants' => 'boolean',
            'variants' => 'nullable|array',
            'variants.*.name' => 'required_with:variants|string',
            'variants.*.sku' => 'nullable|string|unique:store_product_variants,sku',
            'variants.*.barcode' => 'nullable|string|unique:store_product_variants,barcode',
            'variants.*.stock_quantity' => 'nullable|integer|min:0',
            'variants.*.min_stock_level' => 'nullable|integer|min:0',
        ]);

        $product = $this->productService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $product,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $product = $this->productService->get($id);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'sku' => 'nullable|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'category_id' => 'sometimes|integer|exists:store_categories,id',
            'supplier_id' => 'nullable|integer|exists:store_suppliers,id',
            'description' => 'nullable|string|max:500',
            'cost_price' => 'sometimes|numeric|min:0',
            'sale_price' => 'sometimes|numeric|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:1',
            'unit' => 'nullable|string|max:20',
            'has_variants' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
            'variants' => 'nullable|array',
        ]);

        $product = $this->productService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->productService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Producto desactivado correctamente.',
        ]);
    }

    public function adjustStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:store_products,id',
            'type' => 'required|in:purchase_entry,sale_entry,adjustment_entry',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'notes' => 'required|string|max:500',
        ]);

        $movement = $this->productService->adjustStock(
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

    public function categories(): JsonResponse
    {
        $categories = $this->productService->getCategories();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $category = $this->productService->createCategory($validated);

        return response()->json([
            'success' => true,
            'data' => $category,
        ], 201);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $category = $this->productService->updateCategory($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $category,
        ]);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $this->productService->deleteCategory($id);

        return response()->json([
            'success' => true,
            'message' => 'Categoría desactivada correctamente.',
        ]);
    }

    public function suppliers(): JsonResponse
    {
        $suppliers = $this->productService->getSuppliers();

        return response()->json([
            'success' => true,
            'data' => $suppliers,
        ]);
    }

    public function lowStock(): JsonResponse
    {
        $products = $this->productService->checkLowStock();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }
}
