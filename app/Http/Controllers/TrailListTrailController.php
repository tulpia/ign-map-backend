<?php

namespace App\Http\Controllers;

use App\Http\Resources\TrailListResource;
use App\Models\Trail;
use App\Models\TrailList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Adds a single trail to, or removes it from, one of the user's lists.
 */
class TrailListTrailController extends Controller
{
    /**
     * Add the trail to the list. Adding a trail already in the list does nothing.
     */
    public function store(Request $request, TrailList $trailList, Trail $trail): TrailListResource|JsonResponse
    {
        if (! $request->user()->can('update', $trailList)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $trailList->trails()->syncWithoutDetaching([$trail->id]);

        return new TrailListResource($trailList->load('trails.images'));
    }

    /**
     * Remove the trail from the list.
     */
    public function destroy(Request $request, TrailList $trailList, Trail $trail): TrailListResource|JsonResponse
    {
        if (! $request->user()->can('update', $trailList)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $trailList->trails()->detach($trail->id);

        return new TrailListResource($trailList->load('trails.images'));
    }
}
