<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('courts.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sport_type' => ['required', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên sân.',
            'name.max' => 'Tên sân không được quá 255 ký tự.',
            'sport_type.required' => 'Vui lòng chọn loại môn thể thao.',
            'is_active.required' => 'Vui lòng chọn trạng thái hoạt động.',
        ];
    }
}
