<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourtRequest;
use App\Http\Requests\UpdateCourtRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourtController extends Controller
{
    public function page()
    {
        return Inertia::render('Courts/Index');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Court::class);

        $query = Court::query();

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        $courts = $query->orderBy('sort_order')->orderBy('name')->paginate(10);

        return CourtResource::collection($courts);
    }

    public function store(StoreCourtRequest $request)
    {
        $court = Court::create($request->validated());

        return (new CourtResource($court))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCourtRequest $request, Court $court)
    {
        $court->update($request->validated());
        return new CourtResource($court);
    }

    public function destroy(Court $court)
    {
        $this->authorize('delete', $court);
        $court->delete();
        return response()->noContent();
    }

    public function edit(Court $court)
    {
        $this->authorize('view', $court);
        $courts = Court::orderBy('sort_order')->orderBy('name')->get();
        return Inertia::render('Courts/Edit', [
            'court' => new CourtResource($court),
            'courts' => CourtResource::collection($courts),
        ]);
    }
}
