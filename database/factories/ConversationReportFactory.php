<?php

namespace Database\Factories;

use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversationReport>
 */
class ConversationReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inquiry_id' => Inquiry::factory(),
            'user_id' => User::factory(),
            'reported_user_id' => User::factory()->state(['role' => 'landlord']),
            'reason' => 'rude',
            'details' => fake()->sentence(),
            'transcript' => [['name' => fake()->name(), 'sent_at' => now()->toIso8601String(), 'message' => fake()->sentence()]],
            'status' => 'open',
        ];
    }
}
