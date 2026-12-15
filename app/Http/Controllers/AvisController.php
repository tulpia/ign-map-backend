<?php

namespace App\Http\Controllers;

use App\Http\Requests\Avis\AvisStoreRequest;
use App\Http\Requests\Avis\AvisUpdateRequest;
use App\Http\Resources\AvisResource;
use App\Models\Avis;
use App\Models\Trail;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Reviews of a trail. The routes are scoped: {avis} always belongs to {trail}.
 */
class AvisController extends Controller
{
    /**
     * Store the current user's review of the trail (one per user and trail).
     */
    public function store(AvisStoreRequest $request, Trail $trail): AvisResource
    {
        $avis = $trail->avis()->make($request->validated());
        $avis->user()->associate($request->user());
        $avis->save();

        return new AvisResource($avis->load('user:id,name'));
    }

    /**
     * Update the review. Ownership is checked by AvisUpdateRequest.
     *
     * @param  Trail  $trail  Needed for the scoped binding of {avis}
     */
    public function update(AvisUpdateRequest $request, Trail $trail, Avis $avis): AvisResource
    {
        $avis->update($request->validated());

        return new AvisResource($avis->load('user:id,name'));
    }

    /**
     * Remove the review.
     *
     * @param  Trail  $trail  Needed for the scoped binding of {avis}
     */
    public function destroy(Trail $trail, Avis $avis): Response
    {
        Gate::authorize('delete', $avis);

        $avis->delete();

        return response()->noContent();
    }
}
