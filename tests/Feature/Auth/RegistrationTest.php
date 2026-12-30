<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'tenant',
            'privacy_consent' => '1',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    #[TestWith(['(02) 8123 4567', true])]
    #[TestWith(['not a number', false])]
    public function test_registration_accepts_only_a_valid_phone_number(string $phone, bool $isValid): void
    {
        $response = $this->post('/register', [
            'name' => 'Test Landlord',
            'email' => 'landlord@example.com',
            'phone' => $phone,
            'role' => 'landlord',
            'privacy_consent' => '1',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $isValid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('phone');
        $this->assertSame($isValid, User::where('phone', $phone)->exists());
    }

    public function test_repeated_sign_ups_from_one_address_are_limited(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('register'))->assertSessionHasErrors('email');
        }

        $this->post(route('register'))->assertTooManyRequests();
        $this->get(route('register'))->assertOk();
    }
}
