<?php

namespace Database\Factories;

use App\Models\LandlordVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LandlordVerification>
 */
class LandlordVerificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'landlord']),
            'document_type' => 'government_id',
            'document_path' => 'verifications/1/document.jpg',
            'status' => 'pending',
        ];
    }
}
