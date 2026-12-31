<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HouseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_states_house_rules_and_can_clear_them_again(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        $room = [
            'name' => 'Room A', 'room_type' => 'private', 'monthly_rent' => 4000, 'deposit' => 8000, 'gender_policy' => 'any',
            'is_available' => '1', 'capacity' => 1,
        ];
        $rules = ['visitor_rule' => 'day_only', 'pets_allowed' => '0', 'smoking_allowed' => '1', 'minimum_stay_months' => '6', 'advance_months' => '2'];

        $this->actingAs($landlord)->post(route('landlord.listings.rooms.store', $listing), [...$room, ...$rules])->assertSessionHasNoErrors();

        $saved = $listing->rooms()->sole();
        $this->assertSame(
            ['Day visitors only', 'No pets', 'Smoking allowed', 'Minimum stay: 6 months', '2 months of advance rent'],
            $saved->houseRules(),
        );
        $this->get(route('landlord.listings.rooms.edit', [$listing, $saved]))
            ->assertSee('<option value="0" selected>No pets</option>', false)
            ->assertSee('<option value="1" selected>Smoking allowed</option>', false);

        $this->put(route('landlord.listings.rooms.update', [$listing, $saved]), [...$room, ...array_fill_keys(array_keys($rules), '')])->assertSessionHasNoErrors();
        $this->assertSame([], $saved->refresh()->houseRules());
    }

    #[TestWith(['visitor_rule', 'sometimes'])]
    #[TestWith(['pets_allowed', 'maybe'])]
    #[TestWith(['minimum_stay_months', '0'])]
    #[TestWith(['advance_months', '13'])]
    public function test_impossible_house_rules_are_rejected(string $field, string $value): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->landlord)
            ->post(route('landlord.listings.rooms.store', $listing), [$field => $value])
            ->assertSessionHasErrors($field);
    }

    public function test_listing_page_shows_only_stated_rules_and_counts_the_advance_rent(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create([
            'monthly_rent' => 4000, 'deposit' => 5000, 'monthly_utilities' => 500, 'advance_months' => 2, 'pets_allowed' => false,
        ]);

        $this->get(route('listings.show', $listing->slug))
            ->assertSee('No pets')
            ->assertSee('2 months of advance rent')
            ->assertSee('Estimated move-in cost: ₱13,500')
            ->assertSee('Includes 2 months of rent and the deposit.')
            ->assertSee('Also includes about ₱500 for utilities.')
            ->assertDontSee('No smoking')
            ->assertDontSee('No visitors');
    }

    /**
     * @param  array<string, mixed>  $matching
     * @param  array<string, mixed>  $other
     */
    #[TestWith([['visitors_allowed' => 1], ['visitor_rule' => 'day_only'], ['visitor_rule' => 'not_allowed'], 'Visitors allowed'])]
    #[TestWith([['pets_allowed' => 1], ['pets_allowed' => true], ['pets_allowed' => false], 'Pets allowed'])]
    #[TestWith([['minimum_stay' => 3], ['minimum_stay_months' => 3], ['minimum_stay_months' => 4], 'Minimum stay of 3 months or less'])]
    public function test_search_by_house_rule_skips_rooms_that_break_or_do_not_state_it(array $filter, array $matching, array $other, string $tag): void
    {
        foreach (['Matching Home' => $matching, 'Other Home' => $other, 'Silent Home' => []] as $title => $rules) {
            Room::factory()->for(Listing::factory()->state(['title' => $title]))->create($rules);
        }

        $response = $this->get(route('listings.search', $filter))
            ->assertOk()
            ->assertSee('Matching Home')
            ->assertDontSee('Other Home')
            ->assertDontSee('Silent Home');
        $this->assertSame([$tag], array_column($response->viewData('filterTags'), 'label'));
    }

    public function test_compare_page_names_the_rooms_only_when_their_rules_differ(): void
    {
        [$mixed, $same] = Listing::factory()->count(2)->create();
        $rules = ['gender_policy' => 'women_only', 'curfew' => '22:00:00', 'pets_allowed' => false];
        Room::factory()->for($mixed)->create([...$rules, 'name' => 'Front Room']);
        Room::factory()->for($mixed)->create(['name' => 'Back Room', 'gender_policy' => 'any', 'curfew' => null]);
        Room::factory()->for($same)->create([...$rules, 'name' => 'Attic Room']);
        Room::factory()->for($same)->create([...$rules, 'name' => 'Garden Room']);

        foreach ([$mixed, $same] as $listing) {
            $this->post(route('comparison.store', $listing));
        }

        $this->get(route('comparison.index'))
            ->assertSeeText('Front Room: Women only · Curfew 10:00 PM · No pets')
            ->assertSeeText('Back Room: Any gender · No curfew')
            ->assertDontSeeText('Attic Room')
            ->assertDontSeeText('Garden Room');
    }

    public function test_admin_sees_the_costs_and_rules_before_approving(): void
    {
        $listing = Listing::factory()->create(['status' => 'pending']);
        Room::factory()->for($listing)->create([
            'monthly_rent' => 4000, 'deposit' => 7000, 'gender_policy' => 'men_only', 'curfew' => null, 'smoking_allowed' => false,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.listings.index'))
            ->assertSeeTextInOrder(['₱4,000', '₱7,000', '₱11,000', 'House rules:', 'Men only · No curfew · No smoking']);
    }

    public function test_safety_tip_is_shown_with_the_contact_forms(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create();
        $tip = 'Visit the room before you pay any deposit';

        $this->get(route('listings.show', $listing->slug))->assertDontSeeText($tip);
        $this->actingAs(User::factory()->create())->get(route('listings.show', $listing->slug))->assertSeeText($tip);
    }

    public function test_house_rule_filters_can_be_saved_as_a_search(): void
    {
        $tenant = User::factory()->create();

        $this->actingAs($tenant)
            ->post(route('tenant.saved-searches.store'), ['name' => 'With my cat', 'pets_allowed' => '1', 'minimum_stay' => '6'])
            ->assertSessionHasNoErrors();

        $this->assertEquals(['pets_allowed' => '1', 'minimum_stay' => '6'], $tenant->savedSearches()->sole()->filters);
    }
}
