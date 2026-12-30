<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RoomAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenants_see_free_beds_and_opening_dates(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 2]);
        Room::factory()->for($listing)->create(['room_type' => 'private', 'is_available' => false, 'available_from' => today()->addDays(10)]);

        $this->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSee('2 of 4 beds left')
            ->assertSeeText('2 beds left')
            ->assertSee('Available from '.today()->addDays(10)->format('M j, Y'));
        $this->get(route('listings.search'))->assertSeeText('2 beds left');
    }

    public function test_opening_date_is_shown_on_cards_only_when_no_room_is_free(): void
    {
        $listing = Listing::factory()->create();
        $room = Room::factory()->for($listing)->create(['room_type' => 'private', 'is_available' => false, 'available_from' => today()->addDays(10)]);
        $label = 'Available from '.today()->addDays(10)->format('M j, Y');

        $this->get(route('listings.search', ['availability' => 'any']))->assertSeeText($label);
        $room->update(['available_from' => today()]);
        $this->get(route('listings.search', ['availability' => 'any']))->assertSeeText($listing->title)->assertDontSeeText('Available from');
    }

    public function test_full_room_is_not_offered_and_returns_when_a_bed_is_free(): void
    {
        $listing = Listing::factory()->create(['is_featured' => true]);
        $room = Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 2, 'occupied_beds' => 2]);
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->get(route('listings.search'))->assertDontSeeText($listing->title);
        $this->get(route('home'))->assertDontSeeText($listing->title);
        $this->get(route('listings.show', $listing->slug))->assertSeeText('Full right now');
        $this->actingAs($tenant)->post(route('tenant.inquiries.store', $listing), [
            'inquiry_room_id' => $room->id, 'inquiry_message' => 'Is there space for me?', 'inquiry_privacy_consent' => '1',
        ])->assertSessionHasErrors('inquiry_room_id');

        $room->update(['occupied_beds' => 1]);
        $this->get(route('listings.search'))->assertSeeText($listing->title);
        $this->post(route('tenant.inquiries.store', $listing), [
            'inquiry_room_id' => $room->id, 'inquiry_message' => 'Is there space for me?', 'inquiry_privacy_consent' => '1',
        ])->assertSessionHasNoErrors();
    }

    public function test_landlord_saves_beds_and_opening_date(): void
    {
        $listing = Listing::factory()->create();
        $url = route('landlord.listings.rooms.store', $listing);
        $date = today()->addWeek()->toDateString();

        $this->actingAs($listing->landlord)->post($url, $this->roomData(['occupied_beds' => 3, 'is_available' => '0', 'available_from' => $date]))
            ->assertSessionHasNoErrors();

        $room = $listing->rooms()->sole();
        $this->assertSame(1, $room->freeBeds());
        $this->assertSame($date, $room->available_from->toDateString());
        $this->get(route('landlord.listings.rooms.edit', [$listing, $room]))->assertOk()->assertSee($date);
    }

    public function test_beds_are_cleared_for_private_rooms_and_dates_for_available_rooms(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->landlord)->post(route('landlord.listings.rooms.store', $listing), $this->roomData([
            'room_type' => 'private', 'occupied_beds' => 3, 'available_from' => today()->addWeek()->toDateString(),
        ]))->assertSessionHasNoErrors();

        $room = $listing->rooms()->sole();
        $this->assertSame(0, $room->occupied_beds);
        $this->assertNull($room->available_from);
    }

    #[TestWith([['occupied_beds' => 5], 'occupied_beds'])]
    #[TestWith([['occupied_beds' => -1], 'occupied_beds'])]
    #[TestWith([['is_available' => '0', 'available_from' => '2020-01-01'], 'available_from'])]
    public function test_impossible_beds_and_dates_are_rejected(array $data, string $field): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->landlord)
            ->post(route('landlord.listings.rooms.store', $listing), $this->roomData($data))
            ->assertSessionHasErrors($field);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function roomData(array $overrides): array
    {
        return [
            'name' => 'Bunk room', 'room_type' => 'shared', 'monthly_rent' => 3000, 'deposit' => 0,
            'gender_policy' => 'any', 'is_available' => '1', 'capacity' => 4, ...$overrides,
        ];
    }
}
