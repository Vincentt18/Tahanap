<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitRequest>
 */
class VisitRequestFactory extends Factory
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
            'requested_at' => now()->addDay(),
            'message' => fake()->optional()->sentence(),
            'status' => 'pending',
            'consent_at' => now(),
        ];
    }

    /**
     * A confirmed visit that is over and that the tenant says they went to.
     */
    public function attended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
            'requested_at' => now()->subHour(),
            'tenant_attended' => true,
        ]);
    }
}
