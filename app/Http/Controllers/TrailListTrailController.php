<?php

namespace App\Http\Controllers;

use App\Http\Resources\TrailListResource;
use App\Models\Trail;
use App\Models\TrailList;
use Illuminate\Support\Facades\Gate;

/**
 * Adds a single trail to, or removes it from, one of the user's lists.
 */
class TrailListTrailController extends Controller
{
    /**
     * Add the trail to the list. Adding a trail already in the list does nothing.
     */
    public function store(TrailList $trailList, Trail $trail): TrailListResource
    {
        Gate::authorize('update', $trailList);

        $trailList->trails()->syncWithoutDetaching([$trail->id]);

        return new TrailListResource($trailList->load('trails.images'));
    }

    /**
     * Remove the trail from the list.
     */
    public function destroy(TrailList $trailList, Trail $trail): TrailListResource
    {
        Gate::authorize('update', $trailList);

        $trailList->trails()->detach($trail->id);

        return new TrailListResource($trailList->load('trails.images'));
    }
}
