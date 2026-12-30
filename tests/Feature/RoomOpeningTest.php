<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Room;
use App\Models\User;
use App\Notifications\RoomsReadyToOpen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RoomOpeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_soon_filter_shows_only_rooms_with_a_future_date(): void
    {
        $opening = $this->closedRoom(today()->addDay()->toDateString())->listing;
        $openedToday = $this->closedRoom(today()->toDateString())->listing;
        $closed = $this->closedRoom(null)->listing;
        $free = Room::factory()->create()->listing;

        $response = $this->get(route('listings.search', ['availability' => 'soon']))->assertOk();

        $this->assertSame([$opening->id], $response->viewData('listings')->pluck('id')->all());
        $response->assertSeeText('Available from '.today()->addDay()->format('M j, Y'));
        $this->assertSame('Opening soon', $response->viewData('filterTags')[0]['label']);
        $this->assertSame([$free->id], $this->get(route('listings.search'))->viewData('listings')->pluck('id')->all());
        $this->get(route('listings.search', ['availability' => 'later']))->assertSessionHasErrors('availability');
        $this->assertCount(4, collect([$opening, $openedToday, $closed, $free])->unique('id'));
    }

    public function test_tenant_can_ask_about_an_opening_soon_room_only(): void
    {
        $room = $this->closedRoom(today()->addWeek()->toDateString(), ['name' => 'Garden room']);
        $listing = $room->listing;
        $closed = $this->closedRoom(null, ['listing_id' => $listing->id, 'name' => 'Attic room']);
        $otherListingRoom = $this->closedRoom(today()->addWeek()->toDateString());
        $tenant = User::factory()->create(['role' => 'tenant']);
        $url = route('tenant.inquiries.store', $listing);
        $data = ['inquiry_message' => 'Can I reserve this room?', 'inquiry_privacy_consent' => '1'];

        $this->actingAs($tenant)->get(route('listings.show', $listing->slug))
            ->assertSee('value="'.$room->id.'"', false)
            ->assertDontSee('value="'.$closed->id.'"', false);
        $this->post($url, [...$data, 'inquiry_room_id' => $closed->id])->assertSessionHasErrors('inquiry_room_id');
        $this->post($url, [...$data, 'inquiry_room_id' => $otherListingRoom->id])->assertSessionHasErrors('inquiry_room_id');
        $this->post($url, [...$data, 'inquiry_room_id' => $room->id])->assertSessionHasNoErrors();

        $this->assertSame($room->id, Inquiry::query()->sole()->room_id);
    }

    public function test_landlord_is_reminded_once_for_each_opening_date(): void
    {
        $room = $this->closedRoom(today()->addDay()->toDateString(), ['name' => 'Garden room']);
        $listing = $room->listing;
        $this->closedRoom(today()->addDay()->toDateString(), ['listing_id' => $listing->id, 'name' => 'Attic room']);

        $this->artisan('rooms:remind-openings')->assertSuccessful();
        $this->assertSame(0, $listing->landlord->notifications()->count());

        $this->travel(1)->days();
        $this->artisan('rooms:remind-openings')->assertSuccessful();
        $this->artisan('rooms:remind-openings')->assertSuccessful();
        $notification = $listing->landlord->notifications()->sole();
        $this->actingAs($listing->landlord)->get(route('notifications.show', $notification->id))
            ->assertRedirect(route('landlord.listings.edit', $listing));

        $room->update(['available_from' => today()->addDays(2)]);
        $this->travel(2)->days();
        $this->artisan('rooms:remind-openings')->assertSuccessful();
        $this->assertSame(2, $listing->landlord->notifications()->count());
    }

    public function test_reminder_names_every_room_in_one_email(): void
    {
        Notification::fake();
        $room = $this->closedRoom(today()->toDateString(), ['name' => 'Garden room']);
        $this->closedRoom(today()->toDateString(), ['listing_id' => $room->listing_id, 'name' => 'Attic room']);

        $this->artisan('rooms:remind-openings')->assertSuccessful();

        Notification::assertCount(1);
        Notification::assertSentTo($room->listing->landlord, function (RoomsReadyToOpen $notification) use ($room): bool {
            $html = (string) $notification->toMail($room->listing->landlord)->render();

            return $notification->roomNames === ['Attic room', 'Garden room']
                && str_contains($html, 'Garden room') && str_contains($html, 'Attic room');
        });
    }

    public function test_no_reminder_for_open_rooms_old_dates_or_hidden_listings(): void
    {
        Notification::fake();
        $this->closedRoom(today()->toDateString(), ['is_available' => true]);
        $this->closedRoom(today()->subDays(Room::OPENING_REMINDER_DAYS + 1)->toDateString());
        $this->closedRoom(null);
        $this->closedRoom(today()->toDateString())->listing->update(['paused_at' => now()]);

        $this->artisan('rooms:remind-openings')->assertSuccessful();

        Notification::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function closedRoom(?string $opensOn, array $attributes = []): Room
    {
        return Room::factory()->create(['is_available' => false, 'available_from' => $opensOn, ...$attributes]);
    }
}
