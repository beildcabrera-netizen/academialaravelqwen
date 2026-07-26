<?php

namespace App\Store\Services;

use App\Store\Models\StoreProduct;
use App\Store\Models\StoreProductVariant;
use App\Store\Models\StoreCategory;
use App\Store\Models\StoreSupplier;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * Retrieve paginated products with optional filters.
     *
     * @param string|null $search Search by name, SKU, or barcode.
     * @param int|null $categoryId Filter by category ID.
     * @param int|null $supplierId Filter by supplier ID.
     * @param bool|null $isActive Filter by active status.
     * @param bool|null $lowStock If true, return only low-stock products.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll($search = null, $categoryId = null, $supplierId = null, $isActive = null, $lowStock = null)
    {
        $query = StoreProduct::with(['category', 'supplier', 'variants']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        if ($lowStock) {
            $query->whereRaw('stock_quantity <= min_stock_level');
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Get a single product by ID with related data.
     *
     * @param int $id The product ID.
     * @return StoreProduct
     */
    public function get(int $id): StoreProduct
    {
        return StoreProduct::with(['category', 'supplier', 'variants', 'inventoryMovements'])->findOrFail($id);
    }

    /**
     * Create a new product with optional variants.
     *
     * @param array $data Product data including name, prices, and optional variants.
     * @return StoreProduct
     */
    public function create(array $data): StoreProduct
    {
        return DB::transaction(function () use ($data) {
            $product = StoreProduct::create([
                'name' => $data['name'],
                'sku' => $data['sku'] ?? $this->generateSku($data['name']),
                'barcode' => $data['barcode'] ?? null,
                'category_id' => $data['category_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'description' => $data['description'] ?? null,
                'cost_price' => $data['cost_price'],
                'sale_price' => $data['sale_price'],
                'min_stock_level' => $data['min_stock_level'] ?? 10,
                'max_stock_level' => $data['max_stock_level'] ?? 100,
                'unit' => $data['unit'] ?? 'unit',
                'has_variants' => $data['has_variants'] ?? false,
            ]);

            if (! empty($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    $product->variants()->create($variant);
                }
            }

            return $product->load(['category', 'supplier', 'variants']);
        });
    }

    /**
     * Update an existing product and its variants.
     *
     * @param int $id The product ID.
     * @param array $data The fields to update.
     * @return StoreProduct
     */
    public function update(int $id, array $data): StoreProduct
    {
        $product = StoreProduct::findOrFail($id);

        DB::transaction(function () use ($product, $data) {
            $product->update($data);

            if (! empty($data['variants'])) {
                foreach ($data['variants'] as $variantData) {
                    if (! empty($variantData['id'])) {
                        $product->variants()->where('id', $variantData['id'])->update($variantData);
                    } else {
                        $product->variants()->create($variantData);
                    }
                }
            }
        });

        return $product->fresh()->load(['category', 'supplier', 'variants']);
    }

    /**
     * Soft-delete a product by deactivating it (fails if sales exist).
     *
     * @param int $id The product ID.
     * @return bool
     */
    public function delete(int $id): bool
    {
        $product = StoreProduct::findOrFail($id);

        if ($product->saleItems()->exists()) {
            throw new \Exception('No se puede eliminar un producto con ventas registradas.');
        }

        $product->update(['is_active' => false]);
        return true;
    }

    /**
     * Adjust stock for a product and record the inventory movement.
     *
     * @param int $productId The product ID.
     * @param string $type Movement type (purchase_entry, sale_entry, or adjustment_entry).
     * @param int $quantity The quantity to adjust.
     * @param float $unitCost The unit cost of the movement.
     * @param string $notes Notes for the movement.
     * @param int $adjustedBy The user performing the adjustment.
     * @return StoreInventoryMovement
     */
    public function adjustStock(int $productId, string $type, int $quantity, float $unitCost, string $notes, int $adjustedBy): StoreInventoryMovement
    {
        $product = StoreProduct::findOrFail($productId);

        return DB::transaction(function () use ($product, $type, $quantity, $unitCost, $notes, $adjustedBy) {
            $totalCost = $unitCost * abs($quantity);

            if ($type === 'purchase_entry' || $type === 'adjustment_entry') {
                $product->increment('stock_quantity', $quantity);
            } elseif ($type === 'sale_entry') {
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
     * Get all active products that are at or below their minimum stock level.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function checkLowStock()
    {
        return StoreProduct::whereRaw('stock_quantity <= min_stock_level')
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get all active categories ordered by name.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategories()
    {
        return StoreCategory::where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Create a new product category.
     *
     * @param array $data Category data.
     * @return StoreCategory
     */
    public function createCategory(array $data): StoreCategory
    {
        return StoreCategory::create($data);
    }

    /**
     * Update an existing product category.
     *
     * @param int $id The category ID.
     * @param array $data The fields to update.
     * @return StoreCategory
     */
    public function updateCategory(int $id, array $data): StoreCategory
    {
        $category = StoreCategory::findOrFail($id);
        $category->update($data);
        return $category->fresh();
    }

    /**
     * Soft-delete a category by deactivating it (fails if products exist).
     *
     * @param int $id The category ID.
     * @return bool
     */
    public function deleteCategory(int $id): bool
    {
        $category = StoreCategory::findOrFail($id);

        if ($category->products()->exists()) {
            throw new \Exception('No se puede eliminar una categoría con productos asociados.');
        }

        $category->update(['is_active' => false]);
        return true;
    }

    /**
     * Get all active suppliers ordered by name.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSuppliers()
    {
        return StoreSupplier::where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Create a new supplier.
     *
     * @param array $data Supplier data.
     * @return StoreSupplier
     */
    public function createSupplier(array $data): StoreSupplier
    {
        return StoreSupplier::create($data);
    }

    /**
     * Update an existing supplier.
     *
     * @param int $id The supplier ID.
     * @param array $data The fields to update.
     * @return StoreSupplier
     */
    public function updateSupplier(int $id, array $data): StoreSupplier
    {
        $supplier = StoreSupplier::findOrFail($id);
        $supplier->update($data);
        return $supplier->fresh();
    }

    private function generateSku(string $name): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3));
        $number = str_pad(StoreProduct::max('id') + 1, 4, '0', STR_PAD_LEFT);
        return "{$prefix}-{$number}";
    }
}
