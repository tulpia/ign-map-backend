<?php

namespace Database\Factories;

use App\Models\Avis;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Avis>
 */
class AvisFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'trail_id' => Trail::factory(),
            'note' => fake()->numberBetween(0, 5),
            'description' => fake()->sentence(),
        ];
    }
}
