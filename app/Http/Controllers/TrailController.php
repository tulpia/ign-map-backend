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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedInclude;
use Spatie\QueryBuilder\Enums\FilterOperator;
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
    ) {}

    /**
     * Display the trails starting inside the map bbox, filtered and sorted.
     */
    public function index(TrailIndexRequest $request): AnonymousResourceCollection
    {
        $trails = QueryBuilder::for(Trail::class)
            ->allowedFilters([
                AllowedFilter::partial('title'),
                AllowedFilter::exact('difficulty'),
                // Numeric filters are upper bounds: filter[distance]=10 means "10 km or less".
                AllowedFilter::operator('distance', FilterOperator::LESS_THAN_OR_EQUAL),
                AllowedFilter::operator('denivele', FilterOperator::LESS_THAN_OR_EQUAL),
                AllowedFilter::operator('time_to_complete', FilterOperator::LESS_THAN_OR_EQUAL),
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
