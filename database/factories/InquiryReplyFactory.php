<?php

namespace Database\Factories;

use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InquiryReply>
 */
class InquiryReplyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'inquiry_id' => Inquiry::factory(),
            'user_id' => User::factory(),
            'message' => fake()->sentence(),
        ];
    }
}
