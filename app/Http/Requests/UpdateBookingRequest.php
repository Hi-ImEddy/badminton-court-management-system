<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bookings.update');
    }

    public function rules(): array
    {
        return [
            'court_id' => ['sometimes', 'required', 'exists:courts,id'],
            'start_time' => ['sometimes', 'required', 'date'],
            'end_time' => ['sometimes', 'required', 'date', 'after:start_time'],
            'customer_phone' => ['sometimes', 'required', 'string'],
            'customer_name' => ['sometimes', 'required', 'string'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.required' => 'Số điện thoại khách hàng là bắt buộc.',
        ];
    }
}
