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
            'location' => [
                'city' => $this->city,
                'department' => $this->department,
            ],
            'stats' => [
                'denivele' => $this->denivele,
                'denivele_negatif' => $this->denivele_negatif,
                'altitude_min' => $this->altitude_min,
                'altitude_max' => $this->altitude_max,
                'is_loop' => $this->is_loop,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'technicity' => $this->technicity,
                'distance' => $this->distance,
                'time_to_complete' => $this->time_to_complete,
                'km_effort' => $this->km_effort,
                'denivele_per_km' => $this->denivele_per_km,
                'estimated_time' => $this->estimated_time,
            ],
            'is_race' => $this->is_race,
            'race' => $this->is_race ? [
                'start_at' => $this->race_start_at?->toIso8601String(),
                'end_at' => $this->race_end_at?->toIso8601String(),
                'url' => $this->race_url,
                'cutoffs' => $this->race_cutoffs ?? [],
                'aid_stations' => $this->race_aid_stations ?? [],
            ] : null,
            'is_fastpack' => $this->is_fastpack,
            'stages' => $this->is_fastpack ? ($this->stages ?? []) : null,
            // Only with ?include=avis (index) and on the detail endpoint.
            'avis' => AvisResource::collection($this->whenLoaded('avis')),
            'avis_count' => $this->whenCounted('avis'),
            // Number of reviews per note, from the reviews already loaded (no extra query).
            'avis_distribution' => $this->whenLoaded('avis', fn () => collect([5, 4, 3, 2, 1])
                ->mapWithKeys(fn (int $note) => [(string) $note => $this->avis->where('note', $note)->count()])),
            'avis_note' => $this->avis_avg_note === null ? null : round((float) $this->avis_avg_note, 1),
        ];
    }
}
