<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\MoveIn;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MoveIn>
 */
class MoveInFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'user_id' => User::factory()->state(['role' => 'tenant']),
            'room_id' => null,
            'moved_in_on' => today(),
            'changed_room' => false,
        ];
    }
}
