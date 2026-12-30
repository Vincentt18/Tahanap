<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\MoveIn;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MoveInTest extends TestCase
{
    use RefreshDatabase;

    public function test_moving_in_takes_a_bed_and_undo_gives_it_back(): void
    {
        $room = Room::factory()->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 1]);
        $inquiry = Inquiry::factory()->for($room->listing)->create();

        $this->actingAs($room->listing->landlord)->get(route('inquiries.show', $inquiry))->assertSee('Mark as moved in');
        $this->markMovedIn($room, $inquiry->tenant)->assertSessionHasNoErrors();

        $this->assertSame(2, $room->fresh()->occupied_beds);
        $this->assertSame('The landlord marked you as moved in at :title', $inquiry->tenant->notifications()->sole()->data['text']);
        $this->get(route('landlord.inquiries.index'))->assertSee("Moved in to {$room->name}")->assertDontSee('Mark as moved in');
        $this->get(route('landlord.statistics'))->assertViewHas('totals', fn (array $totals): bool => $totals['Move-ins'] === 1);

        $this->delete(route('landlord.listings.move-ins.destroy', [$room->listing, MoveIn::query()->sole()]))->assertSessionHasNoErrors();
        $this->assertSame(1, $room->fresh()->occupied_beds);
        $this->assertDatabaseCount('move_ins', 0);
    }

    public function test_a_room_rented_as_a_whole_closes_and_opens_again_after_undo(): void
    {
        $room = Room::factory()->create(['room_type' => 'private', 'capacity' => 2]);
        $visit = VisitRequest::factory()->for($room->listing)->attended()->create();
        $this->actingAs($room->listing->landlord)->get(route('landlord.inquiries.index'))->assertSee('Mark as moved in');

        $this->markMovedIn($room, $visit->tenant)->assertSessionHasNoErrors();
        $this->assertFalse($room->fresh()->isAvailable());

        $this->delete(route('landlord.listings.move-ins.destroy', [$room->listing, MoveIn::query()->sole()]));
        $this->assertTrue($room->fresh()->isAvailable());
    }

    public function test_the_room_stays_the_same_when_not_asked_or_already_full(): void
    {
        $listing = Listing::factory()->create();
        $shared = Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 1]);
        $full = Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 2, 'occupied_beds' => 2]);
        $tenants = Inquiry::factory()->count(2)->for($listing)->create()->pluck('tenant');
        $this->actingAs($listing->landlord);

        $this->markMovedIn($shared, $tenants[0], ['updates_room' => '0'])->assertSessionHasNoErrors();
        $this->markMovedIn($full, $tenants[1])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], [$shared->fresh()->occupied_beds, $full->fresh()->occupied_beds]);

        foreach (MoveIn::query()->get() as $moveIn) {
            $this->delete(route('landlord.listings.move-ins.destroy', [$listing, $moveIn]));
        }
        $this->assertSame([1, 2], [$shared->fresh()->occupied_beds, $full->fresh()->occupied_beds]);
    }

    public function test_only_a_contact_of_the_listing_can_be_marked_and_only_once(): void
    {
        $room = Room::factory()->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 0]);
        $tenant = Inquiry::factory()->for($room->listing)->create()->tenant;
        $otherRoom = Room::factory()->create();
        $this->actingAs($room->listing->landlord);

        $this->markMovedIn($room, User::factory()->create())->assertSessionHasErrors('tenant_id');
        $this->markMovedIn($room, $tenant, ['room_id' => $otherRoom->id])->assertSessionHasErrors('room_id');
        $this->markMovedIn($room, $tenant, ['moved_in_on' => today()->addDay()->toDateString()])->assertSessionHasErrors('moved_in_on');
        $this->assertDatabaseCount('move_ins', 0);

        $this->markMovedIn($room, $tenant)->assertSessionHasNoErrors();
        $this->markMovedIn($room, $tenant)->assertSessionHasErrors('tenant_id');
        $this->assertSame(1, $room->fresh()->occupied_beds);
    }

    public function test_other_people_cannot_record_or_undo_a_move_in(): void
    {
        $room = Room::factory()->create();
        $tenant = Inquiry::factory()->for($room->listing)->create()->tenant;
        $moveIn = MoveIn::factory()->for($room->listing)->create();

        $this->actingAs($tenant)->get(route('inquiries.show', Inquiry::query()->first()))->assertOk()->assertDontSee('Mark as moved in');
        $this->markMovedIn($room, $tenant)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'landlord']));
        $this->markMovedIn($room, $tenant)->assertForbidden();
        $this->delete(route('landlord.listings.move-ins.destroy', [$room->listing, $moveIn]))->assertForbidden();
        $otherListing = Listing::factory()->create();
        $this->actingAs($otherListing->landlord)->delete(route('landlord.listings.move-ins.destroy', [$otherListing, $moveIn]))->assertNotFound();

        $this->assertDatabaseCount('move_ins', 1);
    }

    public function test_the_count_stays_when_the_tenant_deletes_their_account(): void
    {
        $moveIn = MoveIn::factory()->create();
        $moveIn->tenant->delete();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))
            ->assertSee('1 tenant has moved in through Tahanap');
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function markMovedIn(Room $room, User $tenant, array $changes = []): TestResponse
    {
        return $this->post(route('landlord.listings.move-ins.store', $room->listing), [
            'tenant_id' => $tenant->id, 'room_id' => $room->id, 'moved_in_on' => today()->toDateString(), 'updates_room' => '1', ...$changes,
        ]);
    }
}
