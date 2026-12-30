<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\User;
use App\Services\ListingStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatisticsTrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_views_are_counted_per_day(): void
    {
        $listing = Listing::factory()->create();
        $statistics = app(ListingStatistics::class);

        $statistics->recordView($listing);
        $statistics->recordView($listing);
        $this->travel(1)->days();
        $statistics->recordView($listing);

        $trend = $statistics->trends([$listing->id], 7)['trends']['Views'];
        $this->assertSame([0, 0, 0, 0, 0, 2, 1], array_column($trend['bars'], 'value'));
        $this->assertNull($trend['change']);
        $this->assertSame(3, (int) $listing->refresh()->view_count);
    }

    public function test_period_is_compared_with_the_same_number_of_days_before(): void
    {
        $listing = Listing::factory()->create();
        foreach ([0, 6, 7, 13, 14] as $daysAgo) {
            Inquiry::factory()->for($listing)->create(['created_at' => now()->subDays($daysAgo)]);
        }
        Inquiry::factory()->for($listing)->create();
        Inquiry::factory()->create();

        $trend = app(ListingStatistics::class)->trends([$listing->id], 7)['trends']['Inquiries'];

        $this->assertSame(3, $trend['total']);
        $this->assertSame(1, $trend['change']);
        $this->assertSame([1, 0, 0, 0, 0, 0, 2], array_column($trend['bars'], 'value'));
    }

    public function test_weekly_bars_cover_the_whole_period(): void
    {
        $listing = Listing::factory()->create();
        foreach ([0, 83, 84] as $daysAgo) {
            DB::table('listing_view_days')->insert(['listing_id' => $listing->id, 'viewed_on' => today()->subDays($daysAgo)->toDateString(), 'views' => 5]);
        }

        $trend = app(ListingStatistics::class)->trends([$listing->id], 84)['trends']['Views'];

        $this->assertCount(12, $trend['bars']);
        $this->assertSame([5, 5, 10], [$trend['bars'][0]['value'], $trend['bars'][11]['value'], $trend['total']]);
    }

    public function test_landlord_can_filter_by_own_listing_and_period_only(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        Listing::factory()->for($landlord, 'landlord')->create();
        $other = Listing::factory()->create();

        $this->actingAs($landlord)->get(route('landlord.statistics', ['days' => 84, 'listing' => $listing->id]))
            ->assertOk()->assertViewHas('days', 84)->assertViewHas('selectedListing', fn (Listing $selected): bool => $selected->is($listing));
        $this->get(route('landlord.statistics', ['days' => 5, 'listing' => $other->id]))
            ->assertOk()->assertViewHas('days', 30)->assertViewHas('selectedListing', null)->assertDontSee($other->title);
        $this->actingAs(User::factory()->create(['role' => 'landlord']))->get(route('landlord.statistics'))->assertOk();
    }
}
