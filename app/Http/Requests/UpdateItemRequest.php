<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('items.manage');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:product,service'],
            'name' => ['required', 'string', 'max:255'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'track_inventory' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
