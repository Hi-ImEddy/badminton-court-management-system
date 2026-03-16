<?php

namespace App\Services;

use App\Models\Court;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function availableCourts(string $startTime, string $endTime, ?string $sportType = null, ?int $excludeBookingId = null): Collection
    {
        $query = Court::query()
            ->where('is_active', true);

        if ($sportType) {
            $query->where('sport_type', $sportType);
        }

        $query->whereDoesntHave('bookings', function ($q) use ($startTime, $endTime, $excludeBookingId) {
            $q->where('status', '!=', 'cancelled')
              ->where('start_time', '<', $endTime)
              ->where('end_time', '>', $startTime);

            if ($excludeBookingId) {
                $q->where('id', '!=', $excludeBookingId);
            }
        });

        return $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}

