<?php

namespace Tests\Feature\Auth;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_verification_link_works_after_the_browser_check_of_the_host(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url.'&extra=1')->assertForbidden();
        $this->get($url.'&i=1')->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_registration_sends_a_verification_email_and_asks_the_user_to_verify(): void
    {
        Notification::fake();

        $this->followingRedirects()->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'tenant',
            'privacy_consent' => '1',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertOk()->assertSeeText('Verify your email')->assertSeeText('test@example.com');

        Notification::assertSentToTimes(User::query()->sole(), VerifyEmailAddress::class, 1);
    }

    public function test_link_in_the_verification_email_verifies_the_account(): void
    {
        $user = User::factory()->unverified()->create();
        $url = (new VerifyEmailAddress)->toMail($user)->actionUrl;

        $this->actingAs($user)->get($url)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[TestWith(['tenant'])]
    #[TestWith(['landlord'])]
    #[TestWith(['admin'])]
    public function test_unverified_users_are_sent_to_the_verification_page(string $role): void
    {
        $user = User::factory()->unverified()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route("{$role}.dashboard"))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_unverified_tenant_cannot_contact_a_landlord(): void
    {
        Notification::fake();
        $tenant = User::factory()->unverified()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->actingAs($tenant)->post(route('tenant.inquiries.store', $listing), [
            'inquiry_message' => 'Is the kitchen shared?',
            'inquiry_privacy_consent' => '1',
        ])->assertRedirect(route('verification.notice'));
        $this->post(route('tenant.visit-requests.store', $listing), [
            'requested_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'visit_privacy_consent' => '1',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('inquiries', 0);
        $this->assertDatabaseCount('visit_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_changing_email_requires_the_new_address_to_be_verified(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', ['name' => 'New Name', 'email' => $user->email])
            ->assertSessionHasNoErrors();
        Notification::assertNothingSent();

        $this->patch('/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
            ->assertSessionHasNoErrors();
        Notification::assertSentToTimes($user, VerifyEmailAddress::class, 1);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_user_can_open_their_profile_and_resend_the_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/profile')->assertOk();
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentToTimes($user, VerifyEmailAddress::class, 1);
    }
}
