<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourtClosureRequest;
use App\Http\Requests\UpdateCourtClosureRequest;
use App\Http\Resources\CourtClosureResource;
use App\Models\Court;
use App\Models\CourtClosure;

class CourtClosureController extends Controller
{
    public function index(Court $court)
    {
        $this->authorize('view', $court);
        $closures = $court->closures()->orderBy('start_time')->get();
        return CourtClosureResource::collection($closures);
    }

    public function store(StoreCourtClosureRequest $request, Court $court)
    {
        $this->authorize('update', $court);
        $closure = $court->closures()->create($request->validated());
        return (new CourtClosureResource($closure))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCourtClosureRequest $request, Court $court, CourtClosure $closure)
    {
        $this->authorize('update', $court);
        if ($closure->court_id !== $court->id) {
            abort(404);
        }
        $closure->update($request->validated());
        return new CourtClosureResource($closure);
    }

    public function destroy(Court $court, CourtClosure $closure)
    {
        $this->authorize('update', $court);
        if ($closure->court_id !== $court->id) {
            abort(404);
        }
        $closure->delete();
        return response()->noContent();
    }
}
