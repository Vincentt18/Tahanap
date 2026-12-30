<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ListingReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ListingVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_is_emailed_about_approval_and_rejection(): void
    {
        Notification::fake();
        $approved = Listing::factory()->has(Room::factory())->create(['status' => 'pending']);
        $rejected = Listing::factory()->create(['status' => 'pending']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.listings.approve', $approved));
        $this->post(route('admin.listings.reject', $rejected), ['rejection_reason' => 'Please add clearer room details.']);

        Notification::assertSentTo($approved->landlord, fn (ListingReviewed $notification): bool => $notification->status === 'approved');
        Notification::assertSentTo($rejected->landlord, fn (ListingReviewed $notification): bool => $notification->status === 'rejected');
        Notification::assertCount(2);
        $approvedMail = (string) (new ListingReviewed($approved, 'approved'))->toMail($approved->landlord)->render();
        $rejectedMail = (string) (new ListingReviewed($rejected, 'rejected', 'Add clearer details'))->toMail($rejected->landlord)->render();
        $this->assertStringContainsString(route('listings.show', $approved->slug), $approvedMail);
        $this->assertStringContainsString('Add clearer details', $rejectedMail);
        $this->assertStringContainsString(route('landlord.listings.edit', $rejected), $rejectedMail);
    }

    #[TestWith(['pending'])]
    #[TestWith(['rejected'])]
    public function test_only_the_owner_and_admins_can_preview_an_unpublished_listing(string $status): void
    {
        $listing = Listing::factory()->has(Room::factory())->create(['status' => $status]);
        $url = route('listings.show', $listing->slug);

        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->get($url)->assertNotFound();
        $this->actingAs($listing->landlord)->get($url)->assertOk()->assertSee('Preview only.')->assertDontSee('Report this listing');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk()->assertSee('Preview only.');
        $this->assertSame(0, $listing->refresh()->view_count);
    }

    public function test_verified_badge_appears_only_for_verified_landlords(): void
    {
        $listing = Listing::factory()->has(Room::factory())->create(['is_featured' => true]);
        $urls = [route('home'), route('listings.search'), route('listings.show', $listing->slug)];

        foreach ($urls as $url) {
            $this->get($url)->assertDontSee('Verified landlord');
        }
        $listing->landlord->update(['landlord_verified_at' => now()]);
        foreach ($urls as $url) {
            $this->get($url)->assertSee('Verified landlord');
        }
    }

    public function test_admin_chooses_up_to_the_maximum_featured_listings(): void
    {
        $listings = Listing::factory()->count(Listing::MAX_FEATURED + 1)->has(Room::factory())->create();
        $last = $listings->last();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ($listings->take(Listing::MAX_FEATURED) as $listing) {
            $this->patch(route('admin.featured.update', $listing), ['is_featured' => 1])->assertSessionHasNoErrors();
        }
        $this->patch(route('admin.featured.update', $last), ['is_featured' => 1])->assertSessionHasErrors('is_featured');
        $this->assertFalse($last->refresh()->is_featured);
        $this->get(route('home'))->assertSee($listings[0]->title)->assertDontSee($last->title);

        $this->patch(route('admin.featured.update', $listings[0]), ['is_featured' => 0])->assertSessionHasNoErrors();
        $this->patch(route('admin.featured.update', $last), ['is_featured' => 1])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee($last->title)->assertDontSee($listings[0]->title);
        $this->get(route('admin.featured.index'))->assertOk()->assertSee($last->title);
    }

    public function test_unapproved_listings_and_other_roles_cannot_use_featuring(): void
    {
        $listing = Listing::factory()->create(['status' => 'pending']);
        $url = route('admin.featured.update', $listing);

        $this->actingAs($listing->landlord)->patch($url, ['is_featured' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch($url, ['is_featured' => 1])->assertConflict();
        $this->assertFalse($listing->refresh()->is_featured);
    }

    public function test_views_are_counted_once_per_visitor_and_never_for_the_owner(): void
    {
        $listing = Listing::factory()->has(Room::factory())->create();
        $url = route('listings.show', $listing->slug);

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->assertSame(1, (int) $listing->refresh()->view_count);
        $this->flushSession();
        $this->get($url)->assertOk();
        $this->assertSame(2, (int) $listing->refresh()->view_count);
        $this->flushSession();
        $this->actingAs($listing->landlord)->get($url)->assertOk();
        $this->assertSame(2, (int) $listing->refresh()->view_count);
    }

    public function test_landlord_statistics_include_only_their_listings(): void
    {
        $listing = Listing::factory()->create(['title' => 'My House', 'view_count' => 7]);
        Listing::factory()->create(['title' => 'Other House', 'view_count' => 90]);
        Favorite::query()->create(['user_id' => User::factory()->create()->id, 'listing_id' => $listing->id]);
        Inquiry::factory()->count(2)->for($listing)->create();

        $this->actingAs($listing->landlord)->get(route('landlord.statistics'))
            ->assertOk()
            ->assertSee('My House')
            ->assertDontSee('Other House')
            ->assertViewHas('totals', ['Views' => 7, 'Saves' => 1, 'Inquiries' => 2, 'Visit requests' => 0, 'Move-ins' => 0]);
        $this->actingAs(User::factory()->create())->get(route('landlord.statistics'))->assertForbidden();
    }

    #[TestWith([null, '9,000', 'Ask the landlord about utilities'])]
    #[TestWith([0, '9,000', 'Utilities are included in the rent.'])]
    #[TestWith([750, '9,750', 'about ₱750 for utilities'])]
    public function test_listing_shows_the_total_move_in_cost(?int $utilities, string $total, string $explanation): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create(['monthly_rent' => 4000, 'deposit' => 5000, 'monthly_utilities' => $utilities]);

        $this->get(route('listings.show', $listing->slug))
            ->assertSee("Estimated move-in cost: ₱{$total}")
            ->assertSee($explanation);
        $this->withSession(['comparison_listing_ids' => [$listing->id]])
            ->get(route('comparison.index'))->assertOk();
    }
}
