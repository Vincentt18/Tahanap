<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_the_selected_role_and_privacy_consent(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Maya Santos',
            'email' => 'maya@example.test',
            'role' => 'landlord',
            'privacy_consent' => '1',
            'password' => 'RoomFinder#2026',
            'password_confirmation' => 'RoomFinder#2026',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'maya@example.test')->firstOrFail();
        $this->assertSame('landlord', $user->role);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertDatabaseHas('users', ['email' => 'maya@example.test', 'role' => 'landlord']);
    }

    public function test_public_registration_rejects_admin_role_escalation(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'Attempted Admin',
            'email' => 'admin-attempt@example.test',
            'role' => 'admin',
            'privacy_consent' => '1',
            'password' => 'RoomFinder#2026',
            'password_confirmation' => 'RoomFinder#2026',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'admin-attempt@example.test']);
    }

    public function test_registration_requires_privacy_consent(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'Maya Santos',
            'email' => 'maya@example.test',
            'role' => 'tenant',
            'password' => 'RoomFinder#2026',
            'password_confirmation' => 'RoomFinder#2026',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('privacy_consent');
        $this->assertDatabaseMissing('users', ['email' => 'maya@example.test']);
    }

    public function test_tenant_can_reach_only_the_tenant_dashboard(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->get(route('dashboard'))
            ->assertRedirect(route('tenant.dashboard'));

        $this->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSeeText('Tenant account');

        $this->get(route('landlord.dashboard'))->assertForbidden();
    }

    public function test_landlords_and_admins_can_reach_their_role_dashboards(): void
    {
        foreach ([
            'landlord' => ['route' => 'landlord.dashboard', 'title' => 'Landlord account'],
            'admin' => ['route' => 'admin.dashboard', 'title' => 'Admin account'],
        ] as $role => $dashboard) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route($dashboard['route']))
                ->assertOk()
                ->assertSeeText($dashboard['title']);
        }
    }

    public function test_guest_is_redirected_to_login_from_a_role_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_rejects_attempts_after_the_breeze_limit(): void
    {
        $credentials = [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), $credentials)->assertSessionHasErrors('email');
        }

        $response = $this->post(route('login'), $credentials);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->get('email')[0],
        );
    }
}
