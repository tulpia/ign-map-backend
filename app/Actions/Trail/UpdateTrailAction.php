<?php

namespace App\Actions\Trail;

use App\Models\Trail;

/**
 * Action class for updating an existing Trail with its associated files and statistics.
 */
class UpdateTrailAction extends BaseTrailAction
{
    /**
     * Execute the action to update a trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Trail $trail, array $data): Trail
    {
        $trail = $this->transaction(function () use ($trail, $data) {
            $trail->fill($data);

            $this->handleTrace($trail, $data['trace'] ?? null);

            $trail->save();

            // Sending images replaces all the existing ones.
            if (isset($data['images'])) {
                $this->handleImages($trail, $data['images'], true);
            }

            return $trail->load('images');
        });

        // A new trace may start somewhere else.
        if (isset($data['trace'])) {
            $this->locate($trail);
        }

        return $trail;
    }
}
