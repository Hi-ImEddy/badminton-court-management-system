<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('customers.create_update');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required', 
                'string', 
                'regex:/^[0-9]{8,15}$/',
                Rule::unique('customers', 'phone')->ignore($this->customer)
            ],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại chỉ được chứa chữ số và có độ dài từ 8 đến 15 số.',
        ];
    }
}
