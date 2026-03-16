<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchAvailableCourtsRequest;
use App\Http\Resources\CourtResource;
use App\Services\AvailabilityService;

class CourtAvailabilityController extends Controller
{
    protected AvailabilityService $availabilityService;

    public function __construct(AvailabilityService $availabilityService)
    {
        $this->availabilityService = $availabilityService;
    }

    public function __invoke(SearchAvailableCourtsRequest $request)
    {
        $courts = $this->availabilityService->availableCourts(
            $request->start_time,
            $request->end_time,
            $request->sport_type,
            $request->exclude_booking_id
        );

        return CourtResource::collection($courts);
    }
}

