<?php

namespace App\Store\Services;

use App\Store\Models\StorePurchaseOrder;
use App\Store\Models\StoreSupplier;
use App\Store\Models\StoreProduct;
use App\Store\Models\StoreInventoryMovement;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    /**
     * Retrieve paginated purchase orders with optional filters.
     *
     * @param int|null $supplierId Filter by supplier ID.
     * @param string|null $status Filter by order status.
     * @param string|null $dateFrom Filter orders on or after this date.
     * @param string|null $dateTo Filter orders on or before this date.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll($supplierId = null, $status = null, $dateFrom = null, $dateTo = null)
    {
        $query = StorePurchaseOrder::with(['supplier', 'items.product', 'createdBy.person']);

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('order_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('order_date', '<=', $dateTo);
        }

        return $query->orderByDesc('order_date')->paginate(15);
    }

    /**
     * Get a single purchase order by ID with related data.
     *
     * @param int $id The purchase order ID.
     * @return StorePurchaseOrder
     */
    public function get(int $id): StorePurchaseOrder
    {
        return StorePurchaseOrder::with(['supplier', 'items.product', 'createdBy.person', 'receivedBy.person'])->findOrFail($id);
    }

    /**
     * Create a new purchase order with its items.
     *
     * @param array $data Order data including items, supplier_id, and dates.
     * @param int $createdBy The user creating the order.
     * @return StorePurchaseOrder
     */
    public function create(array $data, int $createdBy): StorePurchaseOrder
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $supplier = StoreSupplier::findOrFail($data['supplier_id']);

            $subtotal = collect($data['items'])->reduce(function ($sum, $item) {
                return $sum + ($item['unit_cost'] * $item['quantity']);
            }, 0);

            $order = StorePurchaseOrder::create([
                'supplier_id' => $supplier->id,
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'subtotal' => $subtotal,
                'tax' => $subtotal * 0.16,
                'total' => $subtotal * 1.16,
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                ]);
            }

            return $order->load(['supplier', 'items.product']);
        });
    }

    /**
     * Receive a pending or confirmed purchase order, updating stock quantities.
     *
     * @param int $orderId The purchase order ID to receive.
     * @param int $receivedBy The user receiving the order.
     * @return StorePurchaseOrder
     */
    public function receive(int $orderId, int $receivedBy): StorePurchaseOrder
    {
        $order = StorePurchaseOrder::findOrFail($orderId);

        if ($order->status !== 'pending' && $order->status !== 'confirmed') {
            throw new \Exception('Solo se pueden recibir órdenes pendientes o confirmadas.');
        }

        return DB::transaction(function () use ($order, $receivedBy) {
            foreach ($order->items as $item) {
                $item->update([
                    'quantity_received' => $item->quantity_ordered,
                ]);

                $item->product->increment('stock_quantity', $item->quantity_ordered);

                StoreInventoryMovement::create([
                    'product_id' => $item->product_id,
                    'type' => 'purchase_entry',
                    'quantity' => $item->quantity_ordered,
                    'unit_cost' => $item->unit_cost,
                    'total_cost' => $item->unit_cost * $item->quantity_ordered,
                    'reference_type' => StorePurchaseOrder::class,
                    'reference_id' => $order->id,
                    'notes' => "Recepción de orden #{$order->id}",
                ]);
            }

            $order->update([
                'status' => 'received',
                'received_by' => $receivedBy,
                'received_at' => now(),
            ]);

            return $order->fresh()->load(['supplier', 'items.product']);
        });
    }

    /**
     * Cancel a purchase order that has not yet been received.
     *
     * @param int $orderId The purchase order ID to cancel.
     * @return StorePurchaseOrder
     */
    public function cancel(int $orderId): StorePurchaseOrder
    {
        $order = StorePurchaseOrder::findOrFail($orderId);

        if ($order->status === 'received') {
            throw new \Exception('No se puede cancelar una orden ya recibida.');
        }

        $order->update(['status' => 'cancelled']);

        return $order->fresh()->load(['supplier', 'items.product']);
    }
}
