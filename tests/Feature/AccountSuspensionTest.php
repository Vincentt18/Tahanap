<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Room;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\AccountStatusChanged;
use App\Notifications\VisitRequestCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountSuspensionTest extends TestCase
{
    use RefreshDatabase;

    private const string REASON = 'Repeated fake listings.';

    public function test_suspending_a_landlord_hides_listings_and_cancels_upcoming_visits(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = Listing::factory()->has(Room::factory())->create(['is_featured' => true]);
        $upcomingVisit = VisitRequest::factory()->for($listing)->create(['status' => 'confirmed']);
        $pastVisit = VisitRequest::factory()->for($listing)->create(['status' => 'confirmed', 'requested_at' => now()->subDay()]);
        $otherVisit = VisitRequest::factory()->create(['status' => 'confirmed']);

        $this->actingAs($admin)
            ->post(route('admin.users.suspend', $listing->landlord), ['suspension_reason' => self::REASON])
            ->assertRedirect(route('admin.users.index'));

        $landlord = $listing->landlord->fresh();
        $this->assertTrue($landlord->isSuspended());
        $this->assertSame([self::REASON, $admin->id], [$landlord->suspension_reason, $landlord->suspended_by]);
        $this->assertSame(
            ['cancelled', 'confirmed', 'confirmed'],
            [$upcomingVisit->fresh()->status, $pastVisit->fresh()->status, $otherVisit->fresh()->status],
        );
        Notification::assertSentTo($landlord, AccountStatusChanged::class);
        Notification::assertSentTo($upcomingVisit->tenant, VisitRequestCancelled::class);
        Notification::assertCount(2);

        $this->get(route('admin.users.index'))->assertOk()->assertSee(self::REASON)->assertSee('Restore account');
        $this->actingAs(User::factory()->create());
        $this->get(route('listings.show', $listing->slug))->assertNotFound();
        foreach (['home', 'listings.search', 'sitemap'] as $routeName) {
            $this->get(route($routeName))->assertOk()->assertDontSee($listing->slug);
        }
    }

    public function test_restoring_an_account_makes_its_listings_public_again(): void
    {
        Notification::fake();
        $listing = Listing::factory()->for(User::factory()->create(['role' => 'landlord', 'suspended_at' => now()]), 'landlord')->create();

        $this->get(route('listings.show', $listing->slug))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.users.restore', $listing->landlord))->assertRedirect();

        Notification::assertSentTo($listing->landlord, fn (AccountStatusChanged $notification): bool => ! $notification->isSuspended);
        $this->actingAs(User::factory()->create())->get(route('listings.show', $listing->slug))->assertOk();
    }

    public function test_suspended_user_cannot_log_in_and_is_signed_out_of_open_sessions(): void
    {
        $user = User::factory()->create(['suspended_at' => now()]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account is suspended. Check your email for the reason.']);
        $this->assertGuest();

        $this->actingAs($user)->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee('This account is suspended.');
    }

    public function test_only_admins_can_suspend_and_admin_accounts_are_protected(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $data = ['suspension_reason' => self::REASON];

        $this->actingAs(User::factory()->create(['role' => 'landlord']))->post(route('admin.users.suspend', $user), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.suspend', $user), ['suspension_reason' => 'Bad'])->assertSessionHasErrors('suspension_reason');
        $this->post(route('admin.users.suspend', $admin), $data)->assertConflict();
        $this->post(route('admin.users.suspend', User::factory()->create(['role' => 'admin'])), $data)->assertConflict();
        $this->assertFalse($user->fresh()->isSuspended());

        $user->update(['suspended_at' => now()]);
        $this->post(route('admin.users.suspend', $user), $data)->assertConflict();
        $this->patch(route('admin.users.role.update', $user), ['role' => 'admin'])->assertConflict();
    }

    public function test_replies_and_alerts_stop_for_suspended_accounts(): void
    {
        Notification::fake();
        $inquiry = Inquiry::factory()->create();
        $inquiry->listing->landlord->update(['suspended_at' => now()]);
        Listing::factory()->has(Room::factory())->create();
        SavedSearch::factory()->for(User::factory()->create(['suspended_at' => now()]))->create();

        $this->actingAs($inquiry->tenant)
            ->post(route('inquiries.replies.store', $inquiry), ['message' => 'Hello?'])
            ->assertSessionHasErrors('message');
        $this->artisan('saved-searches:alert')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'name' => 'Site Owner']));
        User::factory()->create(['name' => 'Ana Reyes', 'email' => 'ana@example.com', 'phone' => '0917 555 0000']);
        User::factory()->create(['name' => 'Ben Cruz', 'role' => 'landlord', 'landlord_verified_at' => now()]);
        User::factory()->create(['name' => 'Carla Diaz', 'role' => 'landlord', 'suspended_at' => now()]);

        $expected = [
            [['q' => 'reyes'], ['Ana Reyes']],
            [['q' => 'ana@example'], ['Ana Reyes']],
            [['q' => '555 0000'], ['Ana Reyes']],
            [['role' => 'landlord'], ['Ben Cruz', 'Carla Diaz']],
            [['status' => 'suspended'], ['Carla Diaz']],
            [['status' => 'verified'], ['Ben Cruz']],
            [['status' => 'unverified'], ['Carla Diaz']],
            [['role' => 'landlord', 'status' => 'active'], ['Ben Cruz']],
            [['q' => 'nobody'], []],
        ];
        foreach ($expected as [$filters, $names]) {
            $users = $this->get(route('admin.users.index', $filters))->assertOk()->viewData('users');
            $this->assertSame($names, $users->pluck('name')->all(), json_encode($filters));
        }
        $this->get(route('admin.users.index', ['status' => 'x']))->assertSessionHasErrors('status');
    }
}
