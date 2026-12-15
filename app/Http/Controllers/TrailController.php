<?php

namespace App\Http\Controllers;

use App\Actions\Trail\DeleteTrailAction;
use App\Actions\Trail\StoreTrailAction;
use App\Actions\Trail\UpdateTrailAction;
use App\Http\Requests\Trail\TrailIndexRequest;
use App\Http\Requests\Trail\TrailStoreRequest;
use App\Http\Requests\Trail\TrailUpdateRequest;
use App\Http\Resources\TrailResource;
use App\Models\Trail;
use App\QueryBuilder\IncludeAvisWithAuthor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedInclude;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Controller for handling Trail related API requests.
 */
class TrailController extends Controller
{
    public function __construct(
        private StoreTrailAction $storeTrailAction,
        private UpdateTrailAction $updateTrailAction,
        private DeleteTrailAction $deleteTrailAction
    ) {
        $this->middleware('auth:sanctum')->only(['store', 'update', 'destroy']);
    }

    /**
     * Display a listing of trails with advanced filtering.
     */
    public function index(TrailIndexRequest $request): AnonymousResourceCollection
    {
        $trails = QueryBuilder::for(Trail::class)
            ->allowedFilters([
                'title',
                'difficulty',
                AllowedFilter::callback('distance', function (Builder $query, $value) {
                    $query->where('distance', '<=', $value);
                }),
                AllowedFilter::callback('denivele', function (Builder $query, $value) {
                    $query->where('denivele', '<=', $value);
                }),
                AllowedFilter::callback('time_to_complete', function (Builder $query, $value) {
                    $query->where('time_to_complete', '<=', $value);
                }),
            ])
            // TrailIndexRequest guarantees all four bounds or none.
            ->when($request->filled('lat_min'), function (Builder $query) use ($request) {
                $query->whereBetween('latitude', [$request->float('lat_min'), $request->float('lat_max')])
                    ->whereBetween('longitude', [$request->float('lng_min'), $request->float('lng_max')]);
            })
            // Images are always loaded (withSummary); `avis` also loads each author.
            ->allowedIncludes(['images', AllowedInclude::custom('avis', new IncludeAvisWithAuthor)])
            ->allowedSorts(['title', 'distance', 'denivele', 'time_to_complete'])
            ->withSummary()
            ->paginate(12);

        return TrailResource::collection($trails);
    }

    /**
     * Store a newly created trail.
     */
    public function store(TrailStoreRequest $request): TrailResource
    {
        $trail = $this->storeTrailAction->execute(
            $request->user(),
            $request->validated()
        );

        return new TrailResource($trail->loadSummary());
    }

    /**
     * Display the specified trail.
     */
    public function show(Trail $trail): TrailResource
    {
        return new TrailResource($trail->loadSummary()->load('avis.user:id,name'));
    }

    /**
     * Update the specified trail.
     *
     * @return TrailResource|\Illuminate\Http\JsonResponse
     */
    public function update(TrailUpdateRequest $request, string $id)
    {
        $trail = Trail::findOrFail($id);

        if ($request->user()->can('update', $trail)) {
            $trail = $this->updateTrailAction->execute($trail, $request->validated());

            return new TrailResource($trail->loadSummary());
        }

        return response()->json(['message' => 'Unauthorized.'], 403);
    }

    /**
     * Remove the specified trail.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, string $id)
    {
        $trail = Trail::findOrFail($id);

        if ($request->user()->can('delete', $trail)) {
            $this->deleteTrailAction->execute($trail);

            return response()->noContent();
        }

        return response()->json(['message' => 'Unauthorized.'], 403);
    }
}
