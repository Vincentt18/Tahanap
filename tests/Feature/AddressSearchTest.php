<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\SavedSearchMatched;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AddressSearchTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['mabini', true])]
    #[TestWith(['12 Mabini, Diliman', true])]
    #[TestWith(['diliman sunny', true])]
    #[TestWith(['mabini cubao', false])]
    public function test_verified_people_can_search_by_street_in_any_word_order(string $term, bool $isFound): void
    {
        $listing = $this->listing();

        $response = $this->actingAs(User::factory()->create())->get(route('listings.search', ['q' => $term]))->assertOk();

        $this->assertSame($isFound ? [$listing->id] : [], $response->viewData('listings')->modelKeys());
    }

    public function test_hidden_addresses_cannot_be_guessed_through_search(): void
    {
        $this->listing();

        $this->assertCount(0, $this->get(route('listings.search', ['q' => 'mabini']))->assertSee('Sign in to search by street.')->viewData('listings'));
        $this->assertCount(1, $this->get(route('listings.search', ['q' => 'sunny diliman']))->viewData('listings'));

        $this->actingAs(User::factory()->unverified()->create());
        $this->assertCount(0, $this->get(route('listings.search', ['q' => 'mabini']))->assertSee('Verify your email to search by street.')->viewData('listings'));
    }

    public function test_saved_search_by_street_sends_alerts(): void
    {
        Notification::fake();
        $savedSearch = SavedSearch::factory()->create(['filters' => ['q' => 'mabini']]);
        $this->listing();

        $this->artisan('saved-searches:alert')->assertSuccessful();

        Notification::assertSentTo($savedSearch->user, SavedSearchMatched::class);
    }

    private function listing(): Listing
    {
        return Listing::factory()->has(Room::factory())->create([
            'title' => 'Sunny House', 'neighborhood' => 'Diliman', 'address' => '12 Mabini Street',
        ]);
    }
}
