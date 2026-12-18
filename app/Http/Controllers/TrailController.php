<?php

namespace App\Http\Controllers;

use App\Actions\Trail\DeleteTrailAction;
use App\Actions\Trail\StoreTrailAction;
use App\Actions\Trail\UpdateTrailAction;
use App\Exceptions\Trail\InvalidGpxException;
use App\Http\Requests\Trail\TrailIndexRequest;
use App\Http\Requests\Trail\TrailStoreRequest;
use App\Http\Requests\Trail\TrailUpdateRequest;
use App\Http\Resources\TrailResource;
use App\Models\Trail;
use App\Queries\TrailIndexQuery;
use App\Services\GpxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller for handling Trail related API requests.
 */
class TrailController extends Controller
{
    public function __construct(
        private StoreTrailAction $storeTrailAction,
        private UpdateTrailAction $updateTrailAction,
        private DeleteTrailAction $deleteTrailAction
    ) {}

    /**
     * Display the trails starting inside the map bbox, filtered and sorted.
     */
    public function index(TrailIndexRequest $request): AnonymousResourceCollection
    {
        $trails = TrailIndexQuery::for($request)
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        return TrailResource::collection($trails);
    }

    /**
     * Store a newly created trail.
     */
    public function store(TrailStoreRequest $request): TrailResource
    {
        $trail = $this->storeTrailAction->execute($request->user(), $request->validated());

        return new TrailResource($trail->loadSummary());
    }

    /**
     * Display the specified trail, with its reviews.
     */
    public function show(Trail $trail): TrailResource
    {
        return new TrailResource($trail->loadSummary()->load('avis.user:id,name'));
    }

    /**
     * Download the GPX trace, named after the trail's title.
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
     * The trace as a simplified GeoJSON LineString, for the trail page map and profile.
     *
     * Cached per trail version: the key changes with updated_at, so a new trace
     * is never served stale.
     */
    public function geojson(Trail $trail, GpxService $gpxService): JsonResponse
    {
        $disk = Storage::disk('public');

        abort_unless($trail->trace && $disk->exists($trail->trace), 404, 'Tracé introuvable.');

        $key = "trails.{$trail->id}.geojson.{$trail->updated_at?->getTimestamp()}";

        try {
            $geojson = Cache::remember($key, now()->addWeek(), fn () => $gpxService->geojson($disk->path($trail->trace)));
        } catch (InvalidGpxException) {
            abort(404, 'Tracé illisible.');
        }

        return response()->json($geojson);
    }

    /**
     * Update the specified trail. Ownership is checked by TrailUpdateRequest.
     */
    public function update(TrailUpdateRequest $request, Trail $trail): TrailResource
    {
        $trail = $this->updateTrailAction->execute($trail, $request->validated());

        return new TrailResource($trail->loadSummary());
    }

    /**
     * Remove the specified trail and its files.
     */
    public function destroy(Trail $trail): Response
    {
        Gate::authorize('delete', $trail);

        $this->deleteTrailAction->execute($trail);

        return response()->noContent();
    }
}
