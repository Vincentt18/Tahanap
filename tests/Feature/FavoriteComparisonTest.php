<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_save_and_remove_a_favorite(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['title' => 'Saved campus home', 'status' => 'approved']);
        Room::factory()->for($listing)->create();

        $this->actingAs($tenant)
            ->from(route('listings.search'))
            ->post(route('tenant.favorites.store', $listing))
            ->assertRedirect(route('listings.search'));
        $this->actingAs($tenant)
            ->post(route('tenant.favorites.store', $listing))
            ->assertRedirect(route('listings.search'));
        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $tenant->id,
            'listing_id' => $listing->id,
        ]);

        $this->get(route('tenant.favorites.index'))
            ->assertOk()
            ->assertSeeText('Saved campus home')
            ->assertSeeText('Your favorites');

        $this->actingAs($tenant)
            ->from(route('tenant.favorites.index'))
            ->delete(route('tenant.favorites.destroy', $listing))
            ->assertRedirect(route('tenant.favorites.index'));
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $tenant->id,
            'listing_id' => $listing->id,
        ]);
    }

    public function test_tenant_sees_favorite_controls_on_listing_pages(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create([
            'title' => 'Favorite-ready home',
            'status' => 'approved',
            'is_featured' => true,
        ]);
        Room::factory()->for($listing)->create(['is_available' => true]);

        $this->actingAs($tenant)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeText('Favorite-ready home')
            ->assertSee('data-favorite-button', false);

        $this->get(route('listings.search'))
            ->assertOk()
            ->assertSeeText('Favorite-ready home')
            ->assertSee('data-favorite-button', false);

        $this->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSeeText('Favorite-ready home')
            ->assertSee('data-favorite-button', false);
    }

    public function test_guest_and_non_tenant_cannot_use_favorite_routes(): void
    {
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->post(route('tenant.favorites.store', $listing))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->post(route('tenant.favorites.store', $listing))
            ->assertForbidden();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_tenant_cannot_favorite_an_unapproved_listing(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'pending']);

        $this->actingAs($tenant)
            ->post(route('tenant.favorites.store', $listing))
            ->assertNotFound();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_guest_can_compare_up_to_three_approved_listings_and_remove_one(): void
    {
        $listings = Listing::factory()
            ->count(4)
            ->sequence(
                ['title' => 'Compare home one'],
                ['title' => 'Compare home two'],
                ['title' => 'Compare home three'],
                ['title' => 'Compare home four'],
            )
            ->create(['status' => 'approved']);

        foreach ($listings as $listing) {
            Room::factory()->for($listing)->create();
        }

        foreach ($listings->take(3) as $listing) {
            $this->post(route('comparison.store', $listing))
                ->assertRedirect(route('comparison.index'));
        }

        $this->from(route('listings.search'))
            ->post(route('comparison.store', $listings[3]))
            ->assertRedirect(route('comparison.index'))
            ->assertSessionHasErrors('comparison');

        $this->get(route('comparison.index'))
            ->assertOk()
            ->assertSeeText('Compare home one')
            ->assertSeeText('Compare home two')
            ->assertSeeText('Compare home three')
            ->assertDontSeeText('Compare home four');

        $this->delete(route('comparison.destroy', $listings[1]))
            ->assertRedirect(route('comparison.index'));

        $this->get(route('comparison.index'))
            ->assertOk()
            ->assertDontSeeText('Compare home two');
    }

    public function test_guest_cannot_add_an_unapproved_listing_to_comparison(): void
    {
        $listing = Listing::factory()->create(['status' => 'pending']);

        $this->post(route('comparison.store', $listing))->assertNotFound();
        $this->get(route('comparison.index'))->assertOk()->assertSeeText('Choose a few places to compare.');
    }
}
