<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchAvailableCourtsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('calendar.view');
    }

    public function rules(): array
    {
        return [
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'sport_type' => ['nullable', 'string'],
            'exclude_booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
        ];
    }
}

