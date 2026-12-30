<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListingReport>
 */
class ListingReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'user_id' => User::factory(),
            'reason' => 'scam',
            'details' => fake()->sentence(),
            'status' => 'open',
        ];
    }
}
