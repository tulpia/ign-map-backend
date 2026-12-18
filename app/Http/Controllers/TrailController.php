<?php

namespace App\Http\Controllers;

use App\Http\Requests\Trail\TrailStoreRequest;
use App\Http\Requests\Trail\TrailUpdateRequest;
use App\Http\Resources\TrailResource;
use App\Models\Trail;
use App\Queries\TrailIndexQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrailController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum')->only(['store', 'update', 'destroy']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->input('per_page', 12), 1), 100);

        $trails = TrailIndexQuery::apply(Trail::query()->with(['images', 'user']), $request)
            ->paginate($perPage)
            ->withQueryString();

        return TrailResource::collection($trails);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TrailStoreRequest $request)
    {
        // On sauvegarde le trace
        $trail = new Trail($request->validated());

        return $request->user()->trails()->save($trail);
    }

    /**
     * Display the specified resource.
     */
    public function show(Trail $trail): TrailResource
    {
        return new TrailResource($trail->load(['images']));
    }

    /**
     * Téléchargement du tracé GPX (nommé d'après le titre du trail).
     */
    public function gpx(Trail $trail): StreamedResponse
    {
        $disk = Storage::disk('public');

        abort_unless($trail->trace && $disk->exists($trail->trace), 404, 'Tracé introuvable.');

        return $disk->download($trail->trace, Str::slug($trail->title).'.gpx', [
            'Content-Type' => 'application/gpx+xml',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TrailUpdateRequest $request, string $id)
    {
        $trail = Trail::with('images')->findOrFail($id);

        if ($trail && $request->user()->can('update', $trail)) {
            $trail->update($request->validated());

            return response()->json(['message' => 'Trail updated successfully', 'trail' => $trail->toResource()]);
        }

        return response()->json(['message' => 'Unauthorized.'], 403);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, Request $request)
    {
        $trail = Trail::findOrFail($id);

        if ($request->user()->can('delete', $trail)) {
            Trail::destroy($id);

            return response()->noContent();
        }

        return response()->json(['message' => 'Unauthorized.'], 403);
    }
}
