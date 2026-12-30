<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->streetName().' Boarding House';

        return [
            'user_id' => User::factory()->state(['role' => 'landlord']),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 99999),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'neighborhood' => fake()->city(),
            'latitude' => fake()->latitude(14.4, 14.8),
            'longitude' => fake()->longitude(120.9, 121.1),
            'status' => 'approved',
            'approved_at' => now(),
        ];
    }
}
