<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class OtherDevicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_the_password_signs_out_other_devices_only(): void
    {
        $user = User::factory()->create();
        $otherDevice = $this->signIn($user);
        $this->useDevice([]);
        $this->signIn($user);

        $this->put(route('password.update'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->useDevice(session()->all());
        $this->get(route('tenant.dashboard'))->assertOk();

        $this->useDevice($otherDevice);
        $this->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_resetting_the_password_signs_out_every_device(): void
    {
        $user = User::factory()->create();
        $otherDevice = $this->signIn($user);
        $this->useDevice([]);

        $this->post(route('password.store'), [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));

        $this->useDevice($otherDevice);
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_old_remember_me_cookie_stops_working_and_the_current_one_is_renewed(): void
    {
        $user = User::factory()->create();
        $cookieName = Auth::guard()->getRecallerName();
        $oldCookie = $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])->getCookie($cookieName)->getValue();

        $newCookie = $this->withCookie($cookieName, $oldCookie)->put(route('password.update'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->getCookie($cookieName)->getValue();

        $this->useDevice([]);
        $this->withCookie($cookieName, $newCookie)->get(route('tenant.dashboard'))->assertOk();
        $this->useDevice([]);
        $this->withCookie($cookieName, $oldCookie)->get(route('tenant.dashboard'))->assertRedirect(route('login'));
    }

    /**
     * @return array<string, mixed> The session of the device that signed in.
     */
    private function signIn(User $user): array
    {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        return session()->all();
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function useDevice(array $session): void
    {
        $this->flushSession();
        Auth::forgetGuards();
        $this->withSession($session);
    }
}
