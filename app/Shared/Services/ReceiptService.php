<?php

namespace App\Shared\Services;

use App\Shared\Models\CashSession;
use App\Shared\Models\StoreSale;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReceiptService
{
    /**
     * Generate a unique sequential receipt number for the current date.
     *
     * @return string
     */
    public function generateReceiptNumber(): string
    {
        $date = Carbon::now()->format('Ymd');
        $prefix = "REC-{$date}";

        $lastReceipt = CashSession::where('receipt_number', 'like', "{$prefix}%")
            ->orderByDesc('receipt_number')
            ->first();

        if ($lastReceipt) {
            $lastNumber = (int) substr($lastReceipt->receipt_number, -3);
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return "{$prefix}-{$newNumber}";
    }

    /**
     * Generate a unique sequential ticket number for the current date.
     *
     * @return string
     */
    public function generateTicketNumber(): string
    {
        $date = Carbon::now()->format('Ymd');
        $prefix = "TKT-{$date}";

        $lastTicket = StoreSale::where('ticket_number', 'like', "{$prefix}%")
            ->orderByDesc('ticket_number')
            ->first();

        if ($lastTicket) {
            $lastNumber = (int) substr($lastTicket->ticket_number, -3);
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return "{$prefix}-{$newNumber}";
    }

    /**
     * Generate and assign a receipt number to an academic payment.
     *
     * @param int $paymentId The academic payment ID
     *
     * @return string The generated receipt number
     */
    public function generateReceiptForPayment(int $paymentId): string
    {
        $payment = \App\Academy\Models\AcademicPayment::with(['enrollment.student.person', 'enrollment.group'])->findOrFail($paymentId);

        $receiptNumber = $this->generateReceiptNumber();

        $payment->update(['receipt_number' => $receiptNumber]);

        return $receiptNumber;
    }

    /**
     * Generate and assign a ticket number to a store sale.
     *
     * @param int $saleId The store sale ID
     *
     * @return string The generated ticket number
     */
    public function generateTicketForSale(int $saleId): string
    {
        $sale = StoreSale::findOrFail($saleId);

        $ticketNumber = $this->generateTicketNumber();

        $sale->update(['ticket_number' => $ticketNumber]);

        return $ticketNumber;
    }
}
