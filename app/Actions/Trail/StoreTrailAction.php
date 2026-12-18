<?php

namespace App\Actions\Trail;

use App\Models\Trail;
use App\Models\User;

/**
 * Action class for creating a new Trail with its associated files and statistics.
 */
class StoreTrailAction extends BaseTrailAction
{
    /**
     * Execute the action to create a trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Trail
    {
        $trail = $this->transaction(function () use ($user, $data) {
            $trail = new Trail($data);
            $trail->user()->associate($user);

            $this->handleTrace($trail, $data['trace'] ?? null);

            $trail->save();

            $this->handleImages($trail, $data['images'] ?? null);

            return $trail;
        });

        $this->locate($trail);

        return $trail;
    }
}
