<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'debt_balance' => (float) $this->debt_balance,
            'created_at' => $this->created_at->toIso8601String(),
            'bookings_count' => $this->whenCounted('bookings'),
        ];
    }
}
