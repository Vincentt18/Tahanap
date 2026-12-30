<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ReferencePoint;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_decision_is_recorded_with_who_made_it(): void
    {
        Storage::fake(LandlordVerification::DISK);
        Storage::disk(LandlordVerification::DISK)->put('verifications/id.png', 'image');
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Ana Admin']);
        $reason = ['rejection_reason' => 'The photos show another house.'];
        $pending = Listing::factory()->has(Room::factory())->count(2)->create(['status' => 'pending']);
        $listing = Listing::factory()->has(Room::factory())->create();
        $reports = ListingReport::factory()->for($listing)->count(2)->create();
        $verifications = LandlordVerification::factory()->count(2)->create(['document_path' => 'verifications/id.png']);
        $review = Review::factory()->for($listing)->create(['comment' => 'Rude words here', 'landlord_reply' => 'Rude reply']);
        $user = User::factory()->create();
        $point = ReferencePoint::factory()->create();
        $pointData = ['name' => 'New College', 'slug' => 'new-college', 'type' => 'college', 'latitude' => 14.6, 'longitude' => 121, 'is_active' => 1];

        $this->actingAs($admin);
        $steps = [
            ['listing_approved', 'post', route('admin.listings.approve', $pending[0]), []],
            ['listing_rejected', 'post', route('admin.listings.reject', $pending[1]), $reason],
            ['listing_featured', 'patch', route('admin.featured.update', $listing), ['is_featured' => 1]],
            ['listing_unfeatured', 'patch', route('admin.featured.update', $listing), ['is_featured' => 0]],
            ['report_dismissed', 'patch', route('admin.reports.dismiss', $reports[0]), []],
            ['review_reply_deleted', 'delete', route('reviews.reply.destroy', $review), []],
            ['review_deleted', 'delete', route('admin.reviews.destroy', $review), []],
            ['listing_taken_down', 'post', route('admin.reports.take-down', $reports[1]), $reason],
            ['document_opened', 'get', route('admin.verifications.document', $verifications[0]), []],
            ['landlord_verified', 'post', route('admin.verifications.approve', $verifications[0]), []],
            ['verification_removed', 'delete', route('admin.users.unverify', $verifications[0]->landlord), []],
            ['verification_rejected', 'post', route('admin.verifications.reject', $verifications[1]), $reason],
            ['account_suspended', 'post', route('admin.users.suspend', $user), ['suspension_reason' => 'Repeated fake reports.']],
            ['account_restored', 'delete', route('admin.users.restore', $user), []],
            ['role_changed', 'patch', route('admin.users.role.update', $user), ['role' => 'landlord']],
            ['reference_point_created', 'post', route('admin.reference-points.store'), $pointData],
            ['reference_point_updated', 'put', route('admin.reference-points.update', $point), ['name' => 'Old College', 'slug' => 'old-college'] + $pointData],
            ['reference_point_deleted', 'delete', route('admin.reference-points.destroy', $point), []],
        ];

        foreach ($steps as $index => [$action, $method, $url, $data]) {
            $response = $method === 'get' ? $this->get($url) : $this->{$method}($url, $data);
            $response->assertSessionHasNoErrors();
            $this->assertLessThan(400, $response->getStatusCode(), $action);
            $this->assertSame($action, AdminAction::query()->latest('id')->first()?->action);
            $this->assertDatabaseCount('admin_actions', $index + 1);
        }

        $this->assertSame([$admin->id], AdminAction::query()->distinct()->pluck('admin_id')->all());
        $this->get(route('admin.history'))->assertOk()->assertSee('By Ana Admin')->assertSee('Rude words here')->assertSee('Tenant → Landlord');
        $this->assertCount(1, $this->get(route('admin.history', ['action' => 'review_deleted']))->viewData('actions'));
        $this->assertCount(0, $this->get(route('admin.history', ['q' => 'nobody']))->viewData('actions'));
    }

    public function test_history_is_for_admins_only_and_survives_a_deleted_admin(): void
    {
        $action = AdminAction::factory()->create(['admin_name' => 'Former Admin']);
        $action->admin_id = User::factory()->create(['role' => 'admin'])->id;
        $action->save();

        $this->get(route('admin.history'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->get(route('admin.history'))->assertForbidden();

        User::query()->find($action->admin_id)->delete();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.history'))->assertSee('By Former Admin');
    }

    public function test_entries_older_than_one_year_are_deleted(): void
    {
        $recent = AdminAction::factory()->create(['created_at' => now()->subDays(364)]);
        AdminAction::factory()->create(['created_at' => now()->subDays(366)]);

        $this->artisan('model:prune', ['--model' => [AdminAction::class]])->assertSuccessful();

        $this->assertTrue(AdminAction::query()->sole()->is($recent));
    }

    public function test_the_last_admin_cannot_delete_their_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertAuthenticatedAs($admin);
        $this->assertModelExists($admin);

        User::factory()->create(['role' => 'admin']);
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertModelMissing($admin);
    }
}
