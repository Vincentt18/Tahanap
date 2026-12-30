<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_landlord_phone_number_saved_in_profile_appears_on_their_listing(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create(['status' => 'approved']);

        $this->actingAs($landlord)
            ->patch('/profile', ['name' => $landlord->name, 'email' => $landlord->email, 'phone' => '+63 917 123 4567'])
            ->assertSessionHasNoErrors();

        $this->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSeeText('+63 917 123 4567');
    }

    public function test_phone_number_can_be_removed_from_profile(): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        $this->actingAs($user)
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->phone);
    }

    #[TestWith(['call me maybe'])]
    #[TestWith(['123456'])]
    #[TestWith(['1234567890123456'])]
    public function test_invalid_phone_number_is_rejected(string $phone): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        $this->actingAs($user)
            ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => $phone])
            ->assertSessionHasErrors('phone');

        $this->assertSame('09171234567', $user->fresh()->phone);
    }
}
