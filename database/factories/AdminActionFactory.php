<?php

namespace Database\Factories;

use App\Models\AdminAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminAction>
 */
class AdminActionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => User::factory()->state(['role' => 'admin']),
            'admin_name' => fake()->name(),
            'action' => 'listing_approved',
            'subject' => fake()->sentence(3),
            'details' => null,
        ];
    }
}
