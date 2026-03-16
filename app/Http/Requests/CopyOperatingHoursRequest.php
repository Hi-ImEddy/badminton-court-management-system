<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CopyOperatingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('courts.manage');
    }

    public function rules(): array
    {
        return [
            'source_court_id' => ['required', 'exists:courts,id'],
            'mode' => ['required', 'in:replace,append'],
        ];
    }

    public function messages(): array
    {
        return [
            'source_court_id.required' => 'Vui lòng chọn sân nguồn.',
            'source_court_id.exists' => 'Sân nguồn không tồn tại.',
            'mode.required' => 'Vui lòng chọn chế độ sao chép.',
            'mode.in' => 'Chế độ sao chép không hợp lệ.',
        ];
    }
}
