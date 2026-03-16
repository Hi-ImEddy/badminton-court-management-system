<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Booking;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    protected InvoiceService $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Preview or Create Invoice for a Booking
     * If invoice exists, return it. If not, generate draft.
     */
    public function preview(Booking $booking)
    {
        $this->authorize('view', $booking);
        
        $invoice = $this->invoiceService->generateInvoice($booking);
        
        return new InvoiceResource($invoice->load('payments', 'customer'));
    }
}
