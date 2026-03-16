<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'customer_id' => $this->customer_id,
            'court_id' => $this->court_id,
            'start_time' => $this->start_time?->toIso8601String(),
            'end_time' => $this->end_time?->toIso8601String(),
            'status' => $this->status,
            'deposit_amount' => (float) $this->deposit_amount,
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'court' => CourtResource::make($this->whenLoaded('court')),
            'invoice' => InvoiceResource::make($this->whenLoaded('invoice')),
            'items' => BookingItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
