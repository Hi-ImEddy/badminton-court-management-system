<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    protected PricingService $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * Generate an invoice for a booking.
     * Recalculates total price based on booking duration and pricing rules.
     */
    public function generateInvoice(Booking $booking): Invoice
    {
        // Check if invoice already exists
        if ($booking->invoice) {
            return $booking->invoice;
        }

        return DB::transaction(function () use ($booking) {
            // 1. Calculate Booking Fee using PricingService
            $pricingResult = $this->pricingService->calculatePrice(
                $booking->court_id,
                $booking->start_time,
                $booking->end_time
            );
            $courtPrice = $pricingResult['total_amount'];

            // 2. Calculate Items Fee
            $itemsPrice = (float) $booking->items()->sum('total_price');

            $booking->priceBreakdowns()->delete();
            if (!empty($pricingResult['breakdowns'])) {
                $booking->priceBreakdowns()->createMany(
                    collect($pricingResult['breakdowns'])->map(function ($breakdown) {
                        return [
                            'pricing_rule_id' => $breakdown['pricing_rule_id'],
                            'start_time' => $breakdown['start_time'],
                            'end_time' => $breakdown['end_time'],
                            'minutes' => $breakdown['minutes'],
                            'price_per_hour' => $breakdown['price_per_hour'],
                            'amount' => $breakdown['amount'],
                        ];
                    })->all()
                );
            }

            $subtotal = $courtPrice + $itemsPrice;
            $discount = 0; // Can be applied later
            $deposit = $booking->deposit_amount ?? 0;
            
            $finalAmount = $subtotal - $discount;
            $debtAmount = $finalAmount - $deposit; // Initially debt is total - deposit

            $invoice = Invoice::create([
                'code' => 'INV-' . strtoupper(Str::random(8)),
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discount,
                'deposit_applied' => $deposit,
                'final_amount' => $finalAmount,
                'paid_amount' => $deposit, // Deposit counts as paid
                'debt_amount' => max(0, $debtAmount),
                'status' => $debtAmount <= 0 ? 'paid' : 'pending',
                'issued_at' => now(),
            ]);

            return $invoice;
        });
    }

    public function recalculateInvoice(Booking $booking): ?Invoice
    {
        $booking->loadMissing('invoice', 'items');

        if (!$booking->invoice) {
            return null;
        }

        return DB::transaction(function () use ($booking) {
            $pricingResult = $this->pricingService->calculatePrice(
                $booking->court_id,
                $booking->start_time,
                $booking->end_time
            );

            $courtPrice = $pricingResult['total_amount'];
            $itemsPrice = (float) $booking->items()->sum('total_price');

            $booking->priceBreakdowns()->delete();
            if (!empty($pricingResult['breakdowns'])) {
                $booking->priceBreakdowns()->createMany(
                    collect($pricingResult['breakdowns'])->map(function ($breakdown) {
                        return [
                            'pricing_rule_id' => $breakdown['pricing_rule_id'],
                            'start_time' => $breakdown['start_time'],
                            'end_time' => $breakdown['end_time'],
                            'minutes' => $breakdown['minutes'],
                            'price_per_hour' => $breakdown['price_per_hour'],
                            'amount' => $breakdown['amount'],
                        ];
                    })->all()
                );
            }

            $subtotal = $courtPrice + $itemsPrice;
            $discount = $booking->invoice->discount_amount ?? 0;
            $deposit = $booking->deposit_amount ?? 0;
            $finalAmount = $subtotal - $discount;

            $invoice = $booking->invoice;
            $invoice->subtotal_amount = $subtotal;
            $invoice->discount_amount = $discount;
            $invoice->deposit_applied = $deposit;
            $invoice->final_amount = $finalAmount;
            $invoice->paid_amount = max(0, $invoice->paid_amount);
            $invoice->debt_amount = max(0, $finalAmount - $invoice->paid_amount);

            if ($invoice->debt_amount <= 0) {
                $invoice->status = 'paid';
            } elseif ($invoice->paid_amount > 0) {
                $invoice->status = 'partial';
            } else {
                $invoice->status = 'pending';
            }

            $invoice->save();

            return $invoice;
        });
    }

    /**
     * Process a payment for an invoice.
     */
    public function processPayment(Invoice $invoice, float $amount, string $method, ?string $ref = null): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $ref) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'method' => $method,
                'transaction_ref' => $ref,
                'paid_at' => now(),
            ]);

            // Update Invoice
            $invoice->paid_amount += $amount;
            $invoice->debt_amount = max(0, $invoice->final_amount - $invoice->paid_amount);
            
            if ($invoice->debt_amount <= 0) {
                $invoice->status = 'paid';
                $invoice->booking->update(['status' => 'completed']);
            } else {
                $invoice->status = 'partial';
            }
            $invoice->save();

            // Update Customer Balance/Debt
            // If payment exceeds debt, add to customer balance (credit)
            // If debt remains, it's tracked in invoice. Customer 'debt_balance' is usually sum of all unpaid invoices.
            // For simple implementation, we update customer debt_balance based on remaining debt of this invoice?
            // Or easier: Customer debt_balance is a running total.
            // When invoice is created (unpaid), customer debt increases.
            // When payment is made, customer debt decreases.
            
            // Let's adjust Customer debt logic:
            // This requires we increased customer debt when Invoice was created.
            // Let's stick to Invoice tracking for now to keep it simple. 
            // We can recalculate customer total debt by summing unpaid invoices.

            return $payment;
        });
    }
}
