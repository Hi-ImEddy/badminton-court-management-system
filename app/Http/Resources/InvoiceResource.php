<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'booking_id' => $this->booking_id,
            'customer_name' => $this->customer->name,
            'subtotal_amount' => (float) $this->subtotal_amount,
            'discount_amount' => (float) $this->discount_amount,
            'deposit_applied' => (float) $this->deposit_applied,
            'final_amount' => (float) $this->final_amount,
            'paid_amount' => (float) $this->paid_amount,
            'debt_amount' => (float) $this->debt_amount,
            'status' => $this->status,
            'issued_at' => $this->issued_at->toIso8601String(),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
