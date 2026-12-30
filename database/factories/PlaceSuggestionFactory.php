<?php

namespace Database\Factories;

use App\Models\PlaceSuggestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaceSuggestion>
 */
class PlaceSuggestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->company(),
            'type' => 'college',
            'address' => fake()->address(),
            'status' => 'open',
        ];
    }
}
