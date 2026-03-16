<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'sport_type',
        'court_id',
        'days_of_week',
        'start_time',
        'end_time',
        'price_per_hour',
        'priority',
        'name',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'price_per_hour' => 'decimal:2',
    ];

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}
