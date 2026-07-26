<?php

namespace App\Store\Services;

use App\Store\Models\StoreSale;
use App\Store\Models\StoreProduct;
use App\Store\Models\StoreSaleItem;
use App\Shared\Models\CashSession;
use App\Shared\Models\CashMovement;
use App\Shared\Services\ReceiptService;
use Illuminate\Support\Facades\DB;

class SaleService
{
    private ReceiptService $receiptService;

    public function __construct()
    {
        $this->receiptService = new ReceiptService();
    }

    /**
     * Retrieve paginated sales with optional filters.
     *
     * @param string|null $dateFrom Filter sales on or after this date.
     * @param string|null $dateTo Filter sales on or before this date.
     * @param int|null $cashierId Filter by cashier user ID.
     * @param string|null $paymentMethod Filter by payment method.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll($dateFrom = null, $dateTo = null, $cashierId = null, $paymentMethod = null)
    {
        $query = StoreSale::with(['cashier.person', 'items.product']);

        if ($dateFrom) {
            $query->whereDate('sale_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('sale_date', '<=', $dateTo);
        }

        if ($cashierId) {
            $query->where('cashier_id', $cashierId);
        }

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }

        return $query->orderByDesc('sale_date')->paginate(15);
    }

    /**
     * Get a single sale by ID with related data.
     *
     * @param int $id The sale ID.
     * @return StoreSale
     */
    public function get(int $id): StoreSale
    {
        return StoreSale::with(['cashier.person', 'items.product', 'cashSession'])->findOrFail($id);
    }

    /**
     * Create a new sale, decrement stock, generate receipt, and record cash movement.
     *
     * @param array $data Sale data including items, payment_method, and optional cash_received.
     * @param int $cashierId The cashier user ID performing the sale.
     * @return StoreSale
     */
    public function create(array $data, int $cashierId): StoreSale
    {
        return DB::transaction(function () use ($data, $cashierId) {
            $cashSession = CashSession::where('user_id', $cashierId)
                ->where('status', 'open')
                ->first();

            if (! $cashSession) {
                throw new \Exception('No hay una sesión de caja abierta.');
            }

            $subtotal = 0;
            $totalDiscount = 0;
            $totalTax = 0;

            $items = collect($data['items'])->map(function ($item) use (&$subtotal, &$totalDiscount, &$totalTax) {
                $product = StoreProduct::findOrFail($item['product_id']);

                if ($product->stock_quantity < $item['quantity']) {
                    throw new \Exception("Stock insuficiente para {$product->name}. Disponible: {$product->stock_quantity}");
                }

                $lineTotal = $product->sale_price * $item['quantity'];
                $lineDiscount = $item['discount'] ?? 0;
                $lineTax = ($lineTotal - $lineDiscount) * 0.16;

                $subtotal += $lineTotal;
                $totalDiscount += $lineDiscount;
                $totalTax += $lineTax;

                return [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->sale_price,
                    'discount' => $lineDiscount,
                    'tax' => $lineTax,
                    'line_total' => $lineTotal - $lineDiscount + $lineTax,
                ];
            });

            $total = $subtotal - $totalDiscount + $totalTax;

            $sale = StoreSale::create([
                'cash_session_id' => $cashSession->id,
                'cashier_id' => $cashierId,
                'subtotal' => $subtotal,
                'total_discount' => $totalDiscount,
                'total_tax' => $totalTax,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'cash_received' => $data['cash_received'] ?? null,
                'change_amount' => $data['cash_received'] ? $data['cash_received'] - $total : null,
                'reference_code' => $data['reference_code'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                StoreSaleItem::create(array_merge($item, ['store_sale_id' => $sale->id]));

                $product = StoreProduct::find($item['product_id']);
                $product->decrement('stock_quantity', $item['quantity']);
            }

            $ticketNumber = $this->receiptService->generateTicketForSale($sale->id);

            CashMovement::create([
                'cash_session_id' => $cashSession->id,
                'type' => 'income',
                'module' => 'store',
                'amount' => $total,
                'description' => "Venta #{$ticketNumber}",
                'reference_type' => StoreSale::class,
                'reference_id' => $sale->id,
                'registered_by' => $cashierId,
            ]);

            return $sale->load(['cashier.person', 'items.product']);
        });
    }

    /**
     * Void a sale, restore stock, and record the reverse cash movement.
     *
     * @param int $saleId The sale ID to void.
     * @param string $reason The reason for voiding the sale.
     * @param int $voidedBy The user voiding the sale.
     * @return StoreSale
     */
    public function voidSale(int $saleId, string $reason, int $voidedBy): StoreSale
    {
        $sale = StoreSale::findOrFail($saleId);

        if ($sale->is_voided) {
            throw new \Exception('La venta ya fue anulada.');
        }

        return DB::transaction(function () use ($sale, $reason, $voidedBy) {
            foreach ($sale->items as $item) {
                $item->product->increment('stock_quantity', $item->quantity);
            }

            CashMovement::create([
                'cash_session_id' => $sale->cash_session_id,
                'type' => 'expense',
                'module' => 'store',
                'amount' => $sale->total,
                'description' => "Anulación de venta #{$sale->ticket_number}",
                'reference_type' => StoreSale::class,
                'reference_id' => $sale->id,
                'registered_by' => $voidedBy,
            ]);

            $sale->update([
                'is_voided' => true,
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => $voidedBy,
            ]);

            return $sale->fresh()->load(['cashier.person', 'items.product']);
        });
    }
}
