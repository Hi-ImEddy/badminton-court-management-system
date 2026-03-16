<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecurringBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bookings.create');
    }

    public function rules(): array
    {
        return [
            'customer_phone' => ['required', 'string'],
            'customer_name' => ['required', 'string'],
            'court_id' => ['required', 'exists:courts,id'],
            'start_date' => ['required', 'date'],
            'months' => ['required', 'integer', 'in:1,2'],
            'skip_conflicts' => ['sometimes', 'boolean'],
            'patterns' => ['required', 'array', 'min:1'],
            'patterns.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'patterns.*.start_time' => ['required', 'date_format:H:i'],
            'patterns.*.end_time' => ['required', 'date_format:H:i', 'after:patterns.*.start_time'],
            'note' => ['nullable', 'string'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.required' => 'Số điện thoại khách hàng là bắt buộc.',
        ];
    }
}
