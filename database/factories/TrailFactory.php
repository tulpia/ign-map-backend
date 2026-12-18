<?php

namespace Database\Factories;

use App\Enums\Trail\TrailTechnicity;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trail>
 */
class TrailFactory extends Factory
{
    /**
     * Define the model's default state: a trail starting around Annecy, with
     * no time entered (the duration is estimated from the km-effort).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->paragraph(),
            'trace' => 'traces/'.fake()->uuid().'.gpx',
            'latitude' => fake()->latitude(45.85, 45.95),
            'longitude' => fake()->longitude(6.05, 6.20),
            'distance' => fake()->randomFloat(2, 1, 40),
            'denivele' => fake()->numberBetween(0, 2500),
            'technicity' => fake()->randomElement(TrailTechnicity::cases()),
            'time_to_complete' => null,
        ];
    }

    /**
     * Place the trail's start point.
     */
    public function at(float $latitude, float $longitude): static
    {
        return $this->state(fn () => ['latitude' => $latitude, 'longitude' => $longitude]);
    }

    /**
     * Mark the trail as a race edition.
     */
    public function race(string $startAt, ?string $endAt = null): static
    {
        return $this->state(fn () => [
            'is_race' => true,
            'race_start_at' => $startAt,
            'race_end_at' => $endAt,
        ]);
    }

    /**
     * Mark the trail as a two-stage fastpack.
     */
    public function fastpack(): static
    {
        return $this->state(fn () => [
            'is_fastpack' => true,
            'stages' => [
                ['name' => 'Jour 1', 'end_km' => 30, 'sleep_type' => 'refuge_garde'],
                ['name' => 'Jour 2', 'end_km' => 60, 'sleep_type' => null],
            ],
        ]);
    }
}
