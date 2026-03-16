<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourtOperatingHourRequest;
use App\Http\Requests\UpdateCourtOperatingHourRequest;
use App\Http\Requests\CopyOperatingHoursRequest;
use App\Http\Resources\CourtOperatingHourResource;
use App\Models\Court;
use App\Models\CourtOperatingHour;
use Illuminate\Http\Request;

class CourtOperatingHourController extends Controller
{
    public function index(Court $court)
    {
        $this->authorize('view', $court);
        $hours = $court->operatingHours()->orderBy('start_time')->get();
        return CourtOperatingHourResource::collection($hours);
    }

    public function store(StoreCourtOperatingHourRequest $request, Court $court)
    {
        $this->authorize('update', $court);
        $hour = $court->operatingHours()->create($request->validated());
        return (new CourtOperatingHourResource($hour))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCourtOperatingHourRequest $request, Court $court, CourtOperatingHour $operatingHour)
    {
        $this->authorize('update', $court);
        if ($operatingHour->court_id !== $court->id) {
            abort(404);
        }
        $operatingHour->update($request->validated());
        return new CourtOperatingHourResource($operatingHour);
    }

    public function destroy(Court $court, CourtOperatingHour $operatingHour)
    {
        $this->authorize('update', $court);
        if ($operatingHour->court_id !== $court->id) {
            abort(404);
        }
        $operatingHour->delete();
        return response()->noContent();
    }

    public function copy(CopyOperatingHoursRequest $request, Court $court)
    {
        $this->authorize('update', $court);
        $sourceId = (int) $request->source_court_id;
        $mode = $request->mode; // replace | append

        if ($mode === 'replace') {
            $court->operatingHours()->delete();
        }

        $sourceHours = CourtOperatingHour::where('court_id', $sourceId)->get();
        foreach ($sourceHours as $row) {
            $court->operatingHours()->create([
                'days_of_week' => $row->days_of_week,
                'start_time' => $row->start_time,
                'end_time' => $row->end_time,
                'is_active' => $row->is_active,
            ]);
        }

        $hours = $court->operatingHours()->orderBy('start_time')->get();
        return CourtOperatingHourResource::collection($hours);
    }
}
