<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected InvoiceService $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    public function store(StorePaymentRequest $request)
    {
        $invoice = Invoice::findOrFail($request->invoice_id);
        $this->authorize('update', $invoice);

        $payment = $this->invoiceService->processPayment(
            $invoice,
            $request->amount,
            $request->method,
            $request->transaction_ref
        );

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }
}
