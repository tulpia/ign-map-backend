<?php

namespace Database\Factories;

use App\Enums\Trail\TrailTechnicity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trail>
 */
class TrailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->paragraph(),
            'trace' => 'traces/test.gpx',
            'latitude' => fake()->randomFloat(6, 45.1, 45.9),
            'longitude' => fake()->randomFloat(6, 5.7, 7.1),
            'distance' => fake()->randomFloat(2, 5, 80),
            'denivele' => fake()->numberBetween(100, 4000),
            'technicity' => fake()->randomElement(TrailTechnicity::cases()),
            'time_to_complete' => null,
        ];
    }

    public function race(string $startAt, ?string $endAt = null): static
    {
        return $this->state(fn () => [
            'is_race' => true,
            'race_start_at' => $startAt,
            'race_end_at' => $endAt,
        ]);
    }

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
