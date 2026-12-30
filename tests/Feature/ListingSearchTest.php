<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\User;
use App\Services\ListingSearch;
use Database\Seeders\AmenitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_approved_featured_listings_and_search_options(): void
    {
        $listing = Listing::factory()->create(['title' => 'Campus Corner Home', 'is_featured' => true]);
        Room::factory()->for($listing)->create(['is_available' => true]);
        $point = ReferencePoint::factory()->create(['name' => 'North College']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSeeText('Hanap-tahanan, malapit lang.')
            ->assertSeeText('Campus Corner Home')
            ->assertSeeText('North College')
            ->assertSee(route('listings.search'), false);
    }

    public function test_search_page_provides_a_mobile_filter_dialog_and_desktop_filters(): void
    {
        $this->get(route('listings.search'))
            ->assertOk()
            ->assertSeeText('Open filters')
            ->assertSee('<dialog', false)
            ->assertSee('id="mobile-min_rent"', false)
            ->assertSee('id="desktop-min_rent"', false);
    }

    public function test_search_combines_rent_room_utility_curfew_and_walking_filters(): void
    {
        $referencePoint = ReferencePoint::factory()->create([
            'latitude' => 14.6,
            'longitude' => 121.0,
        ]);
        $matchingListing = $this->createApprovedListing('Near campus home', 14.6001, 121.0001);
        $distantListing = $this->createApprovedListing('Far workplace home', 14.62, 121.0);
        $this->createAvailableRoom($matchingListing, [
            'room_type' => 'private',
            'monthly_rent' => 6200,
            'gender_policy' => 'any',
            'curfew' => null,
        ]);
        $this->createAvailableRoom($distantListing, [
            'room_type' => 'private',
            'monthly_rent' => 6200,
            'gender_policy' => 'any',
            'curfew' => null,
        ]);
        $water = Amenity::create(['name' => 'Water', 'slug' => 'water', 'category' => 'utility']);
        $matchingListing->amenities()->attach($water);
        $distantListing->amenities()->attach($water);

        $response = $this->get(route('listings.search', [
            'reference_point_id' => $referencePoint->id,
            'walking_minutes' => 5,
            'min_rent' => 5000,
            'max_rent' => 7000,
            'utilities' => ['water'],
            'room_type' => 'private',
            'gender_policy' => 'any',
            'curfew' => 'none',
            'availability' => 'available',
            'sort' => 'distance',
        ]));

        $response->assertOk()
            ->assertSeeText('Near campus home')
            ->assertSeeText('approximate')
            ->assertDontSeeText('Far workplace home')
            ->assertSee('name="min_rent" type="number"', false)
            ->assertSee('value="5000"', false);
    }

    public function test_twenty_plus_walking_filter_includes_far_approved_rooms(): void
    {
        $referencePoint = ReferencePoint::factory()->create([
            'latitude' => 14.6,
            'longitude' => 121.0,
        ]);
        $farListing = $this->createApprovedListing('Far but affordable', 14.62, 121.0);
        $this->createAvailableRoom($farListing);

        $response = $this->get(route('listings.search', [
            'reference_point_id' => $referencePoint->id,
            'walking_minutes' => 20,
            'availability' => 'available',
            'sort' => 'distance',
        ]));

        $response->assertOk()
            ->assertSeeText('Far but affordable')
            ->assertSeeText('37 min · approximate');
    }

    public function test_up_to_twenty_minutes_leaves_out_farther_rooms(): void
    {
        $referencePoint = ReferencePoint::factory()->create(['latitude' => 14.6, 'longitude' => 121.0]);
        $this->createAvailableRoom($this->createApprovedListing('Within twenty', 14.609, 121.0));
        $this->createAvailableRoom($this->createApprovedListing('Beyond twenty', 14.62, 121.0));

        $this->get(route('listings.search', ['reference_point_id' => $referencePoint->id, 'walking_minutes' => 'max20']))
            ->assertOk()
            ->assertSeeText('Within twenty')
            ->assertDontSeeText('Beyond twenty')
            ->assertSeeText('Up to 20 minutes’ walk')
            ->assertSee('<option value="max20" selected>', false);
        $this->get(route('listings.search', ['walking_minutes' => 'max30']))->assertSessionHasErrors('walking_minutes');
    }

    public function test_every_amenity_filter_shows_only_rooms_with_all_chosen_amenities(): void
    {
        $this->seed(AmenitySeeder::class);
        $complete = $this->createApprovedListing('Complete home', 14.6, 121.0);
        $partial = $this->createApprovedListing('Partial home', 14.6, 121.0);
        $this->createAvailableRoom($complete);
        $this->createAvailableRoom($partial);
        $slugs = array_keys([...ListingSearch::UTILITIES, ...ListingSearch::AMENITIES]);
        $complete->amenities()->attach(Amenity::query()->whereIn('slug', $slugs)->pluck('id'));
        $partial->amenities()->attach(Amenity::query()->where('slug', 'parking')->value('id'));

        $this->get(route('listings.search', ['utilities' => ['parking']]))->assertSeeText('Complete home')->assertSeeText('Partial home');
        $this->get(route('listings.search', ['utilities' => $slugs]))->assertSeeText('Complete home')->assertDontSeeText('Partial home');
        $this->get(route('listings.search', ['utilities' => ['swimming-pool']]))->assertSessionHasErrors('utilities.0');
    }

    public function test_search_map_hides_precise_coordinates_from_guests(): void
    {
        $listing = $this->createApprovedListing('Map privacy home', 14.6412345, 121.0712345);
        $this->createAvailableRoom($listing);

        $this->get(route('listings.search'))
            ->assertOk()
            ->assertSee('14.64', false)
            ->assertSee('121.07', false)
            ->assertDontSee('14.6412345', false)
            ->assertDontSee('121.0712345', false);

        $this->actingAs(User::factory()->create(['role' => 'tenant']))
            ->get(route('listings.search'))
            ->assertOk()
            ->assertSee('14.6412345', false)
            ->assertSee('121.0712345', false);
    }

    public function test_curfew_cutoff_includes_no_curfew_and_later_curfews(): void
    {
        $lateListing = $this->createApprovedListing('Late curfew home');
        $noneListing = $this->createApprovedListing('No curfew home');
        $earlyListing = $this->createApprovedListing('Early curfew home');
        $this->createAvailableRoom($lateListing, ['curfew' => '23:00:00']);
        $this->createAvailableRoom($noneListing, ['curfew' => null]);
        $this->createAvailableRoom($earlyListing, ['curfew' => '20:00:00']);

        $response = $this->get(route('listings.search', ['curfew' => '22:00']));

        $response->assertOk()
            ->assertSeeText('Late curfew home')
            ->assertSeeText('No curfew home')
            ->assertDontSeeText('Early curfew home');
    }

    public function test_search_does_not_show_pending_listings(): void
    {
        $pendingListing = Listing::factory()->create([
            'title' => 'Private pending listing',
            'status' => 'pending',
        ]);
        $this->createAvailableRoom($pendingListing);

        $this->get(route('listings.search'))
            ->assertOk()
            ->assertDontSeeText('Private pending listing');
    }

    public function test_sort_parameter_is_allow_list_validated(): void
    {
        $response = $this->from(route('listings.search'))
            ->get(route('listings.search', ['sort' => 'created_at desc']));

        $response->assertRedirect(route('listings.search'));
        $response->assertSessionHasErrors('sort');
    }

    public function test_public_listing_detail_hides_exact_address_and_phone_from_guests(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'phone' => '09171234567',
        ]);
        $listing = Listing::factory()->for($landlord, 'landlord')->create([
            'title' => 'Safe public listing',
            'address' => '88 Private Street',
            'latitude' => 14.6412345,
            'longitude' => 121.0712345,
            'status' => 'approved',
        ]);
        $this->createAvailableRoom($listing);

        $response = $this->get(route('listings.show', $listing->slug));

        $response->assertOk()
            ->assertSeeText('Safe public listing')
            ->assertSeeText('Sign in to see the exact address')
            ->assertDontSeeText('88 Private Street')
            ->assertSee('14.64', false)
            ->assertSee('121.07', false)
            ->assertDontSee('14.6412345', false)
            ->assertDontSee('121.0712345', false)
            ->assertDontSeeText('09171234567');
    }

    public function test_authenticated_tenant_can_see_exact_listing_address_and_phone(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'phone' => '09171234567',
        ]);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create([
            'address' => '88 Private Street',
            'latitude' => 14.6412345,
            'longitude' => 121.0712345,
            'status' => 'approved',
        ]);
        $this->createAvailableRoom($listing);

        $this->actingAs($tenant)
            ->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSeeText('88 Private Street')
            ->assertSee('14.6412345', false)
            ->assertSee('121.0712345', false)
            ->assertSeeText('09171234567');
    }

    private function createApprovedListing(
        string $title,
        float $latitude = 14.6,
        float $longitude = 121.0,
    ): Listing {
        return Listing::factory()->create([
            'title' => $title,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'status' => 'approved',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAvailableRoom(Listing $listing, array $attributes = []): Room
    {
        return Room::factory()->for($listing)->create($attributes + [
            'is_available' => true,
            'monthly_rent' => 6000,
            'curfew' => null,
        ]);
    }

    public function test_unverified_tenant_cannot_see_exact_location_or_contact_forms(): void
    {
        $listing = Listing::factory()
            ->for(User::factory()->state(['role' => 'landlord', 'phone' => '09171234567']), 'landlord')
            ->create([
                'address' => '88 Private Street',
                'latitude' => 14.6412345,
                'longitude' => 121.0712345,
                'status' => 'approved',
            ]);
        $this->createAvailableRoom($listing);

        $this->actingAs(User::factory()->unverified()->create(['role' => 'tenant']))
            ->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSeeText('Verify your email to see the exact address')
            ->assertDontSeeText('88 Private Street')
            ->assertDontSeeText('09171234567')
            ->assertDontSee('14.6412345', false)
            ->assertDontSee('id="inquiry-form"', false);

        $this->get(route('listings.search'))
            ->assertOk()
            ->assertSeeText('Pins show approximate areas.')
            ->assertDontSee('14.6412345', false)
            ->assertDontSee('121.0712345', false);
    }
}
