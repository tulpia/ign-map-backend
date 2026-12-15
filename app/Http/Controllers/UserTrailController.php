<?php

namespace App\Http\Controllers;

use App\Http\Resources\TrailResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /user/trails: the current user's trails, as a plain (unpaginated) array.
 */
class UserTrailController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        return TrailResource::collection($request->user()->trails()->withSummary()->get());
    }
}
