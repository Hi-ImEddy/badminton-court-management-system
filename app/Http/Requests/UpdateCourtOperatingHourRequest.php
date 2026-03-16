<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourtOperatingHourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('courts.manage');
    }

    public function rules(): array
    {
        return [
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'days_of_week.required' => 'Vui lòng chọn ít nhất một thứ trong tuần.',
            'days_of_week.min' => 'Vui lòng chọn ít nhất một thứ trong tuần.',
            'start_time.required' => 'Vui lòng chọn giờ mở cửa.',
            'end_time.required' => 'Vui lòng chọn giờ đóng cửa.',
            'end_time.after' => 'Giờ đóng cửa phải sau giờ mở cửa.',
        ];
    }
}
