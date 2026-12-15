<?php

namespace Database\Factories;

use App\Enums\Trail\TrailDifficulty;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trail>
 */
class TrailFactory extends Factory
{
    /**
     * Define the model's default state: a trail starting around Annecy.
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
            'difficulty' => fake()->randomElement(TrailDifficulty::cases()),
            'time_to_complete' => fake()->numberBetween(30, 600),
        ];
    }

    /**
     * Place the trail's start point.
     */
    public function at(float $latitude, float $longitude): static
    {
        return $this->state(fn () => ['latitude' => $latitude, 'longitude' => $longitude]);
    }
}
