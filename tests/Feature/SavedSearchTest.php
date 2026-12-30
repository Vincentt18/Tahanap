<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\SavedSearchMatched;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SavedSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_save_view_and_remove_a_search(): void
    {
        $listing = $this->listingWithRent(4000);
        $tenant = User::factory()->create();

        $this->actingAs($tenant)->get(route('listings.search', ['max_rent' => 5000]))->assertOk()->assertSee('Save this search');
        $this->post(route('tenant.saved-searches.store'), ['name' => 'Cheap rooms', 'max_rent' => 5000, 'min_rent' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tenant.saved-searches.index'));

        $savedSearch = SavedSearch::query()->sole();
        $this->assertEquals(['max_rent' => 5000], $savedSearch->filters);
        $this->assertTrue($savedSearch->seenListings->contains($listing));
        $this->get(route('tenant.saved-searches.index'))->assertOk()->assertSee('Cheap rooms')->assertSee('max_rent=5000');
        $this->delete(route('tenant.saved-searches.destroy', $savedSearch))->assertRedirect();
        $this->assertDatabaseCount('saved_searches', 0);
    }

    public function test_saved_searches_are_limited_and_private(): void
    {
        $tenant = User::factory()->create();
        $savedSearches = SavedSearch::factory()->count(SavedSearch::MAX_PER_USER)->for($tenant)->create();

        $this->actingAs($tenant)->post(route('tenant.saved-searches.store'), ['name' => 'One more'])->assertSessionHasErrors('name');
        $this->actingAs(User::factory()->create())
            ->delete(route('tenant.saved-searches.destroy', $savedSearches[0]))->assertNotFound();

        $this->assertDatabaseCount('saved_searches', SavedSearch::MAX_PER_USER);
    }

    public function test_alert_emails_only_new_matches_once(): void
    {
        Notification::fake();
        $this->listingWithRent(4000);
        $tenant = User::factory()->create();
        $this->actingAs($tenant)->post(route('tenant.saved-searches.store'), ['name' => 'Cheap rooms', 'max_rent' => 5000]);

        $this->artisan('saved-searches:alert')->assertSuccessful();
        Notification::assertNothingSent();

        $match = $this->listingWithRent(4500);
        $this->listingWithRent(9000);
        $this->listingWithRent(4500, 'pending');
        $this->artisan('saved-searches:alert')->assertSuccessful();
        $this->artisan('saved-searches:alert')->assertSuccessful();

        Notification::assertSentToTimes($tenant, SavedSearchMatched::class, 1);
        Notification::assertSentTo(
            $tenant,
            fn (SavedSearchMatched $notification): bool => $notification->listingIds === [$match->id],
        );
    }

    public function test_alerts_skip_unverified_accounts_and_inactive_reference_places(): void
    {
        Notification::fake();
        $this->listingWithRent(4000);
        $place = ReferencePoint::factory()->create(['is_active' => false]);
        SavedSearch::factory()->for(User::factory()->unverified())->create();
        SavedSearch::factory()->create(['filters' => ['reference_point_id' => $place->id]]);

        $this->artisan('saved-searches:alert')->assertSuccessful();

        Notification::assertNothingSent();
        $this->actingAs(SavedSearch::query()->latest('id')->first()->user)
            ->get(route('tenant.saved-searches.index'))->assertSee('alerts are paused');
    }

    public function test_alert_email_lists_only_places_that_are_still_public(): void
    {
        $savedSearch = SavedSearch::factory()->create(['filters' => ['max_rent' => 5000]]);
        $public = Listing::factory()->create(['title' => 'Sunny House']);
        $hidden = Listing::factory()->create(['title' => 'Hidden House', 'status' => 'rejected']);
        $notification = new SavedSearchMatched($savedSearch, [$public->id, $hidden->id]);

        $html = (string) $notification->toMail($savedSearch->user)->render();

        $this->assertStringContainsString('Sunny House', $html);
        $this->assertStringNotContainsString('Hidden House', $html);
        $this->assertStringContainsString('max_rent=5000', $html);
        $this->assertFalse((new SavedSearchMatched($savedSearch, [$hidden->id]))->shouldSend($savedSearch->user, 'mail'));
    }

    public function test_alerts_are_scheduled_every_morning(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'saved-searches:alert'));

        $this->assertSame('0 8 * * *', $event?->expression);
    }

    public function test_search_accepts_only_a_minimum_or_only_a_maximum_rent(): void
    {
        $this->get(route('listings.search', ['min_rent' => '', 'max_rent' => 5000]))->assertOk()->assertSessionHasNoErrors();
        $this->get(route('listings.search', ['min_rent' => 5000, 'max_rent' => '']))->assertOk()->assertSessionHasNoErrors();
        $this->get(route('listings.search', ['min_rent' => 5000, 'max_rent' => 4000]))->assertSessionHasErrors('max_rent');
    }

    private function listingWithRent(int $rent, string $status = 'approved'): Listing
    {
        $listing = Listing::factory()->create(['status' => $status]);
        Room::factory()->for($listing)->create(['monthly_rent' => $rent]);

        return $listing;
    }
}
