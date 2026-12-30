<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\AvailabilityCheckDue;
use App\Notifications\LandlordVerificationReviewed;
use App\Notifications\ListingReviewed;
use App\Notifications\ListingsHidden;
use App\Notifications\NewVisitRequestReceived;
use App\Notifications\SavedSearchMatched;
use App\Notifications\VisitRequestAnswered;
use App\Notifications\VisitRequestCancelled;
use App\Notifications\VisitRequestRescheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_visit_answer_appears_in_the_bell_without_a_queue_worker(): void
    {
        config(['queue.default' => 'database']);
        $visit = VisitRequest::factory()->create(['requested_at' => now()->addDay()]);
        $tenant = $visit->tenant;

        $this->actingAs($visit->listing->landlord)->patch(route('landlord.visit-requests.update', $visit), [
            'status' => 'confirmed', 'requested_at' => $visit->requested_at->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jobs', 1);
        $notification = $tenant->notifications()->sole();
        $this->actingAs($tenant)->get(route('home'))->assertSee('1 new notification');
        $this->get(route('notifications.index'))->assertSee('Visit confirmed: '.$visit->listing->title)->assertSee('Mark all as read');
        $this->get(route('notifications.show', $notification->id))->assertRedirect(route('tenant.dashboard'));
        $this->assertNotNull($notification->refresh()->read_at);
        $this->get(route('home'))->assertDontSee('1 new notification');
    }

    public function test_every_bell_entry_opens_a_page_and_follows_the_reader_language(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        $visit = VisitRequest::factory()->for($listing)->for($tenant, 'tenant')->create();
        $search = SavedSearch::factory()->for($tenant)->create(['name' => 'Near UP', 'filters' => ['max_rent' => 9000]]);

        $landlord->notify(new ListingReviewed($listing, 'approved'));
        $landlord->notify(new ListingReviewed($listing, 'rejected', 'Blurry'));
        $landlord->notify(new LandlordVerificationReviewed('approved'));
        $landlord->notify(new LandlordVerificationReviewed('rejected', 'Expired'));
        $landlord->notify(new AvailabilityCheckDue([$listing->id]));
        $landlord->notify(new ListingsHidden([$listing->id]));
        $landlord->notify(new NewVisitRequestReceived($visit));
        $landlord->notify(new VisitRequestRescheduled($visit, 'before'));
        $landlord->notify(new VisitRequestCancelled($visit));
        $tenant->notify(new VisitRequestAnswered($visit, 'declined'));
        $tenant->notify(new SavedSearchMatched($search, [$listing->id]));

        $this->assertSame(9, $landlord->notifications()->count());
        foreach ([$landlord, $tenant] as $user) {
            foreach ($user->notifications as $notification) {
                $this->actingAs($user)->followingRedirects()->get(route('notifications.show', $notification->id))->assertOk();
            }
        }
        $this->actingAs($tenant)->withSession(['locale' => 'fil'])->get(route('notifications.index'))
            ->assertSee(__('New places for “:name”', ['name' => 'Near UP'], 'fil'))->assertDontSee('New places for');
    }

    public function test_notifications_are_private_and_can_be_marked_as_read_together(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $landlord->notify(new LandlordVerificationReviewed('approved'));
        $landlord->notify(new AvailabilityCheckDue([]));
        $url = route('notifications.show', $landlord->notifications()->first()->id);

        $this->get($url)->assertRedirect(route('login'));
        $other = User::factory()->create(['role' => 'landlord']);
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->post(route('notifications.read'))->assertRedirect();
        $this->assertSame(2, $landlord->unreadNotifications()->count());

        $this->actingAs($landlord)->post(route('notifications.read'))->assertRedirect();
        $this->assertSame(0, $landlord->unreadNotifications()->count());
    }

    public function test_notifications_are_removed_with_the_account(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $landlord->notify(new LandlordVerificationReviewed('approved'));

        $this->actingAs($landlord)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_only_notifications_read_long_ago_are_deleted(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        foreach (range(1, 3) as $number) {
            $landlord->notify(new LandlordVerificationReviewed('approved'));
        }
        [$oldRead, $recentRead, $oldUnread] = $landlord->notifications()->get()->all();
        $oldRead->forceFill(['read_at' => now()->subDays(91)])->save();
        $recentRead->forceFill(['read_at' => now()->subDays(89)])->save();
        $oldUnread->forceFill(['created_at' => now()->subYear()])->save();

        $this->artisan('notifications:prune')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$recentRead->id, $oldUnread->id], $landlord->notifications()->pluck('id')->all());
    }
}
