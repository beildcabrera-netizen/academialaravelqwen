<?php

namespace App\Shared\Services;

use App\Shared\Models\CashSession;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptPdfService
{
    /**
     * Generate and download a PDF receipt for an academic payment.
     *
     * @param int $paymentId The academic payment ID
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function generatePaymentReceipt(int $paymentId)
    {
        $payment = \App\Academy\Models\AcademicPayment::with([
            'enrollment.student.person',
            'enrollment.group',
            'enrollment.plan',
            'registeredBy.person',
        ])->findOrFail($paymentId);

        $data = [
            'receipt_number' => $payment->receipt_number,
            'date' => $payment->payment_date,
            'student' => [
                'name' => "{$payment->enrollment->student->person->first_name} {$payment->enrollment->student->person->last_name}",
                'ci' => $payment->enrollment->student->person->ci,
            ],
            'group' => [
                'name' => $payment->enrollment->group->name,
                'plan' => $payment->enrollment->plan->name,
            ],
            'payment' => [
                'amount' => $payment->amount,
                'original_amount' => $payment->original_amount,
                'discount_amount' => $payment->discount_amount,
                'final_amount' => $payment->final_amount ?? $payment->amount,
                'method' => $payment->payment_method,
                'reference' => $payment->reference_code,
            ],
            'promotion' => $payment->promotion ? [
                'name' => $payment->promotion->name,
                'percentage' => $payment->discount_percentage,
            ] : null,
            'registered_by' => "{$payment->registeredBy->person->first_name} {$payment->registeredBy->person->last_name}",
            'business' => [
                'name' => config('academy.business_name', 'Academia de Natación'),
                'address' => config('academy.business_address', ''),
                'phone' => config('academy.business_phone', ''),
            ],
        ];

        $pdf = Pdf::loadView('receipts.payment', $data);

        return $pdf->download("recibo-{$payment->receipt_number}.pdf");
    }

    /**
     * Generate and download a PDF ticket for a store sale.
     *
     * @param int $saleId The store sale ID
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function generateSaleTicket(int $saleId)
    {
        $sale = \App\Store\Models\StoreSale::with(['cashier.person', 'items.product'])->findOrFail($saleId);

        $data = [
            'ticket_number' => $sale->ticket_number,
            'date' => $sale->sale_date,
            'cashier' => "{$sale->cashier->person->first_name} {$sale->cashier->person->last_name}",
            'items' => $sale->items->map(function ($item) {
                return [
                    'name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount' => $item->discount,
                    'total' => $item->line_total,
                ];
            }),
            'subtotal' => $sale->subtotal,
            'discount' => $sale->total_discount,
            'tax' => $sale->total_tax,
            'total' => $sale->total,
            'payment_method' => $sale->payment_method,
            'business' => [
                'name' => config('store.business_name', 'Tienda'),
                'address' => config('store.business_address', ''),
                'phone' => config('store.business_phone', ''),
            ],
        ];

        $pdf = Pdf::loadView('receipts.sale', $data);

        return $pdf->download("ticket-{$sale->ticket_number}.pdf");
    }
}
