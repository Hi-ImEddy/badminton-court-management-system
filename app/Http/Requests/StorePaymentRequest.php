<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('invoices.checkout');
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', 'string', 'in:cash,transfer,card'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
        ];
    }
}
