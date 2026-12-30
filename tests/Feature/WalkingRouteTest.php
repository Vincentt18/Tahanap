<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Services\ListingSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class WalkingRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Http::preventStrayRequests();
        config(['services.walking_routes.url' => 'https://routes.test/foot']);
    }

    public function test_command_saves_real_distances_once_and_sends_only_positions(): void
    {
        $place = ReferencePoint::factory()->create(['latitude' => 14.6, 'longitude' => 121.0]);
        $listing = $this->listingAt(14.601, 121.0);
        $unreachable = $this->listingAt(14.602, 121.0);
        Listing::factory()->create(['status' => 'pending']);
        Http::fake(['routes.test/*' => Http::response([
            'code' => 'Ok', 'distances' => [[0, 790.4, null]],
            'sources' => [['distance' => 4]], 'destinations' => [['distance' => 4], ['distance' => 6], ['distance' => 0]],
        ])]);

        $this->artisan('walking-routes:update')->assertSuccessful();
        $this->artisan('walking-routes:update')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://routes.test/foot/table/v1/foot/121.00000,14.60000;121.00000,14.60100;121.00000,14.60200?'));
        $this->assertDatabaseHas('walking_routes', ['listing_id' => $listing->id, 'reference_point_id' => $place->id, 'meters' => 800]);
        $this->assertDatabaseHas('walking_routes', ['listing_id' => $unreachable->id, 'meters' => null]);
        $this->get(route('listings.search', ['reference_point_id' => $place->id]))
            ->assertSeeText('10 min walk')
            ->assertSeeText('4 min · approximate')
            ->assertSee('Fix the map');
    }

    public function test_search_filters_and_sorts_by_the_real_route(): void
    {
        $place = ReferencePoint::factory()->create(['latitude' => 14.6, 'longitude' => 121.0]);
        $acrossTheRiver = $this->listingAt(14.6005, 121.0);
        $estimated = $this->listingAt(14.602, 121.0);
        DB::table('walking_routes')->insert(['listing_id' => $acrossTheRiver->id, 'reference_point_id' => $place->id, 'meters' => 1600]);
        $otherPlace = ReferencePoint::factory()->create();
        DB::table('walking_routes')->insert(['listing_id' => $estimated->id, 'reference_point_id' => $otherPlace->id, 'meters' => 9000]);
        $search = app(ListingSearch::class);

        $this->assertSame([$estimated->id, $acrossTheRiver->id], $search->query(['sort' => 'distance'], $place)->pluck('listings.id')->all());
        $this->assertSame([$estimated->id], $search->matchingIds(['reference_point_id' => $place->id, 'walking_minutes' => 10]));
        $this->assertSame([$acrossTheRiver->id], $search->matchingIds(['reference_point_id' => $place->id, 'walking_minutes' => 20]));
    }

    public function test_moving_a_listing_or_place_clears_its_routes(): void
    {
        $place = ReferencePoint::factory()->create();
        $listing = $this->listingAt(14.6, 121.0);
        $row = ['listing_id' => $listing->id, 'reference_point_id' => $place->id, 'meters' => 500];

        DB::table('walking_routes')->insert($row);
        $listing->update(['title' => 'New name']);
        $this->assertDatabaseCount('walking_routes', 1);
        $listing->update(['latitude' => 14.7]);
        $this->assertDatabaseCount('walking_routes', 0);

        DB::table('walking_routes')->insert($row);
        $place->update(['longitude' => 121.2]);
        $this->assertDatabaseCount('walking_routes', 0);
    }

    public function test_estimates_stay_when_the_service_fails_or_is_turned_off(): void
    {
        ReferencePoint::factory()->create();
        $this->listingAt(14.6, 121.0);

        Http::fakeSequence('routes.test/*')->pushStatus(500)->push(['code' => 'Ok', 'distances' => [[0]]])->pushFailedConnection();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->artisan('walking-routes:update')->assertFailed();
        }
        config(['services.walking_routes.url' => '']);
        $this->artisan('walking-routes:update')->assertSuccessful();

        Http::assertSentCount(3);
        $this->assertDatabaseCount('walking_routes', 0);
    }

    private function listingAt(float $latitude, float $longitude): Listing
    {
        $listing = Listing::factory()->create(['latitude' => $latitude, 'longitude' => $longitude]);
        Room::factory()->for($listing)->create();

        return $listing;
    }
}
