<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Trail
 */
class TrailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'user_id' => $this->user_id,
            'description' => $this->description,
            'trace' => $this->trace,
            'images' => $this->images->pluck('url'),
            'stats' => [
                'denivele' => $this->denivele,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'difficulty' => $this->difficulty,
                'distance' => $this->distance,
                'time_to_complete' => $this->time_to_complete,
            ],
            // Only with ?include=avis (index) and on the detail endpoint.
            'avis' => AvisResource::collection($this->whenLoaded('avis')),
            'avis_count' => $this->whenCounted('avis'),
            'avis_note' => $this->avis_avg_note === null ? null : round((float) $this->avis_avg_note, 1),
        ];
    }
}
