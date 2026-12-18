<?php

namespace App\Actions\Trail;

use App\Models\Trail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Action class for deleting a Trail and the files it owns.
 */
class DeleteTrailAction
{
    /**
     * Execute the action to delete a trail.
     *
     * The paths are read before the delete: the foreign key cascade removes the
     * trail_images rows with the trail, after which they can no longer be listed.
     */
    public function execute(Trail $trail): void
    {
        $paths = $trail->images()->pluck('path')
            ->push($trail->trace)
            ->filter()
            ->all();

        DB::transaction(fn () => $trail->delete());

        Storage::disk('public')->delete($paths);
    }
}
