<?php

namespace App\Actions\TrailList;

use App\Models\TrailList;

class UpdateTrailListAction
{
    /**
     * Execute the action to update a trail list.
     * When `trails` is sent, it replaces the list's trails (PUT semantics).
     */
    public function execute(TrailList $trailList, array $data): void
    {
        $trailList->update($data);

        if (isset($data['trails'])) {
            $trailIds = array_map('intval', $data['trails']);
            $trailList->trails()->sync($trailIds);
        }
    }
}
