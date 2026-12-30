<?php

namespace Database\Factories;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'tenant']),
            'listing_id' => Listing::factory(),
            'room_id' => null,
            'message' => fake()->sentence(12),
            'status' => 'new',
            'consent_at' => now(),
        ];
    }
}
