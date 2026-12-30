<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The key from the RFC 6238 examples.
     */
    public const string TWO_STEP_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'tenant',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Admins have two-step sign-in turned on, because no admin page opens without it.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            if ($user->role === 'admin') {
                $user->forceFill(['two_factor_secret' => self::TWO_STEP_SECRET, 'two_factor_confirmed_at' => now()]);
            }
        });
    }

    public function withoutTwoStepSignIn(): static
    {
        return $this->afterMaking(fn (User $user) => $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]));
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
