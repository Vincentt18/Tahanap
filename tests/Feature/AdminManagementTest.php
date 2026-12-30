<?php

namespace Tests\Feature;

use App\Models\LandlordVerification;
use App\Models\ReferencePoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_roles_and_verify_or_unverify_landlords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $user), ['role' => 'landlord'])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'landlord',
            'landlord_verified_at' => null,
        ]);

        $verification = LandlordVerification::factory()->for($user, 'landlord')->create();
        $this->post(route('admin.verifications.approve', $verification))
            ->assertRedirect(route('admin.verifications.index'));
        $this->assertNotNull($user->fresh()->landlord_verified_at);

        $this->delete(route('admin.users.unverify', $user))
            ->assertRedirect(route('admin.users.index'));
        $this->assertNull($user->fresh()->landlord_verified_at);

        $this->patch(route('admin.users.role.update', $user), ['role' => 'tenant'])
            ->assertRedirect(route('admin.users.index'));
        $this->assertNull($user->fresh()->landlord_verified_at);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $admin), ['role' => 'tenant'])
            ->assertConflict();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_only_admins_can_open_user_and_reference_point_management(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->get(route('admin.reference-points.index'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_reference_point(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.reference-points.store'), [
                'name' => 'North College',
                'slug' => 'north-college',
                'type' => 'college',
                'address' => '10 Campus Road',
                'latitude' => '14.6000',
                'longitude' => '121.0000',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.reference-points.index'));

        $referencePoint = ReferencePoint::query()->where('slug', 'north-college')->firstOrFail();
        $this->assertTrue($referencePoint->is_active);

        $this->put(route('admin.reference-points.update', $referencePoint), [
            'name' => 'North College Campus',
            'slug' => 'north-college',
            'type' => 'college',
            'address' => '11 Campus Road',
            'latitude' => '14.6100',
            'longitude' => '121.0100',
            'is_active' => '0',
        ])->assertRedirect(route('admin.reference-points.index'));

        $referencePoint->refresh();
        $this->assertSame('North College Campus', $referencePoint->name);
        $this->assertFalse($referencePoint->is_active);

        $this->delete(route('admin.reference-points.destroy', $referencePoint))
            ->assertRedirect(route('admin.reference-points.index'));
        $this->assertDatabaseMissing('reference_points', ['id' => $referencePoint->id]);
    }

    public function test_reference_point_coordinates_are_validated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.reference-points.create'))
            ->post(route('admin.reference-points.store'), [
                'name' => 'Invalid Coordinates',
                'slug' => 'invalid-coordinates',
                'type' => 'factory',
                'latitude' => '91',
                'longitude' => '-181',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.reference-points.create'))
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertDatabaseMissing('reference_points', ['slug' => 'invalid-coordinates']);
    }
}
