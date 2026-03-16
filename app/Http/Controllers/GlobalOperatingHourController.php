<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGlobalOperatingHourRequest;
use App\Http\Requests\UpdateGlobalOperatingHourRequest;
use App\Http\Resources\GlobalOperatingHourResource;
use App\Models\GlobalOperatingHour;

class GlobalOperatingHourController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', \App\Models\Court::class);
        $rows = GlobalOperatingHour::orderBy('start_time')->get();
        return GlobalOperatingHourResource::collection($rows);
    }

    public function store(StoreGlobalOperatingHourRequest $request)
    {
        $row = GlobalOperatingHour::create($request->validated());
        return (new GlobalOperatingHourResource($row))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateGlobalOperatingHourRequest $request, GlobalOperatingHour $globalOperatingHour)
    {
        $globalOperatingHour->update($request->validated());
        return new GlobalOperatingHourResource($globalOperatingHour);
    }

    public function destroy(GlobalOperatingHour $globalOperatingHour)
    {
        $globalOperatingHour->delete();
        return response()->noContent();
    }
}
