<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'name' => fake()->randomElement(['Standard room', 'Corner room', 'Studio room']),
            'room_type' => fake()->randomElement(['private', 'shared', 'studio']),
            'monthly_rent' => fake()->numberBetween(2500, 12000),
            'deposit' => fake()->numberBetween(0, 12000),
            'gender_policy' => fake()->randomElement(['any', 'women_only', 'men_only']),
            'curfew' => fake()->optional()->time('H:i:s'),
            'is_available' => true,
            'capacity' => fake()->numberBetween(1, 4),
        ];
    }
}
