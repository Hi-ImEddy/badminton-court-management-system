<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GlobalOperatingHour extends Model
{
    use HasFactory;

    protected $fillable = [
        'days_of_week',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'is_active' => 'boolean',
    ];
}
