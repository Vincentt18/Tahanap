<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Notifications\AvailabilityCheckDue;
use App\Notifications\ListingsHidden;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ListingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_gets_one_email_about_all_old_listings(): void
    {
        Notification::fake();
        $landlord = User::factory()->create(['role' => 'landlord']);
        $oldListings = Listing::factory()->count(2)->for($landlord, 'landlord')->create(['approved_at' => now()->subDays(31)]);
        Listing::factory()->for($landlord, 'landlord')->create(['approved_at' => now()->subDays(29)]);
        Listing::factory()->for($landlord, 'landlord')->create(['approved_at' => now()->subDays(90), 'availability_confirmed_at' => now()->subDay()]);
        Listing::factory()->create(['status' => 'pending', 'approved_at' => now()->subDays(90)]);
        Listing::factory()->for(User::factory()->create(['role' => 'landlord', 'suspended_at' => now()]), 'landlord')->create(['approved_at' => now()->subDays(90)]);

        $this->artisan('listings:check-availability')->assertSuccessful();
        $this->artisan('listings:check-availability')->assertSuccessful();

        Notification::assertCount(1);
        Notification::assertSentTo($landlord, fn (AvailabilityCheckDue $notification): bool => $notification->listingIds === $oldListings->modelKeys());
        $html = (string) (new AvailabilityCheckDue($oldListings->modelKeys()))->toMail($landlord)->render();
        $this->assertStringContainsString(e($oldListings[0]->title), $html);
        $this->actingAs($landlord)->get(route('landlord.listings.index'))->assertSee('Yes, still available');
    }

    public function test_listing_is_hidden_without_an_answer_and_shown_again_after_one(): void
    {
        Notification::fake();
        $listing = Listing::factory()->has(Room::factory())->create(['approved_at' => now()->subDays(45)]);
        $this->artisan('listings:check-availability');

        $this->travel(13)->days();
        $this->artisan('listings:check-availability');
        $this->get(route('listings.show', $listing->slug))->assertOk();
        $this->travel(1)->days();
        $this->artisan('listings:check-availability');
        $this->artisan('listings:check-availability');

        $this->get(route('listings.show', $listing->slug))->assertNotFound();
        $this->get(route('listings.search'))->assertDontSee($listing->title);
        Notification::assertSentToTimes($listing->landlord, ListingsHidden::class, 1);
        $this->actingAs($listing->landlord)->get(route('landlord.listings.index'))->assertSee('Hidden from tenants');
        $this->patch(route('landlord.listings.availability', $listing), ['is_available' => 1])->assertRedirect();
        $this->assertTrue($listing->fresh()->isPublished());

        $this->travel(31)->days();
        $this->artisan('listings:check-availability');
        $this->assertTrue($listing->fresh()->isPublished(), 'A new check must ask before hiding again.');
        Notification::assertSentToTimes($listing->landlord, AvailabilityCheckDue::class, 2);
    }

    public function test_landlord_can_hide_only_their_own_approved_listing(): void
    {
        $listing = Listing::factory()->create();
        $url = route('landlord.listings.availability', $listing);

        $this->actingAs(User::factory()->create(['role' => 'landlord']))->patch($url, ['is_available' => 0])->assertForbidden();
        $this->actingAs($listing->landlord)->patch($url)->assertSessionHasErrors('is_available');
        $this->patch($url, ['is_available' => 0])->assertRedirect();
        $this->assertFalse($listing->fresh()->isPublished());
        $listing->update(['status' => 'pending']);
        $this->patch($url, ['is_available' => 1])->assertConflict();
    }
}
