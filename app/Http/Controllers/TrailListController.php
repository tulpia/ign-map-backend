<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrailList\StoreTrailListRequest;
use App\Http\Requests\TrailList\UpdateTrailListRequest;
use App\Http\Resources\TrailListResource;
use App\Models\TrailList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The current user's trail lists.
 */
class TrailListController extends Controller
{
    /**
     * List the current user's lists with their trails.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TrailListResource::collection($request->user()->lists()->with('trails.images')->get());
    }

    /**
     * Create a list. Trails are added afterwards (update, or POST /lists/{list}/trails/{trail}).
     */
    public function store(StoreTrailListRequest $request): TrailListResource
    {
        $trailList = $request->user()->lists()->create($request->validated());

        return new TrailListResource($trailList->load('trails.images'));
    }

    /**
     * Display the list.
     */
    public function show(TrailList $trailList): TrailListResource
    {
        Gate::authorize('view', $trailList);

        return new TrailListResource($trailList->load('trails.images'));
    }

    /**
     * Rename the list and, when `trails` is sent, replace its trails.
     * Ownership is checked by UpdateTrailListRequest.
     */
    public function update(UpdateTrailListRequest $request, TrailList $trailList): TrailListResource
    {
        DB::transaction(function () use ($request, $trailList) {
            $trailList->update($request->safe()->only('name'));

            if ($request->has('trails')) {
                $trailList->trails()->sync($request->validated('trails'));
            }
        });

        return new TrailListResource($trailList->load('trails.images'));
    }

    /**
     * Delete the list (its trails are kept).
     */
    public function destroy(TrailList $trailList): Response
    {
        Gate::authorize('delete', $trailList);

        $trailList->delete();

        return response()->noContent();
    }
}
