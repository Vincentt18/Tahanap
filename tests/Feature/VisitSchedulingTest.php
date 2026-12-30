<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestCancelled;
use App\Notifications\VisitRequestRescheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VisitSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-04 08:30:00');
    }

    public function test_tenant_can_cancel_an_upcoming_visit(): void
    {
        Notification::fake();
        $visit = VisitRequest::factory()->create(['status' => 'confirmed']);
        $url = route('tenant.visit-requests.cancel', $visit);

        $this->actingAs($visit->tenant)->get(route('tenant.dashboard'))->assertSee('Cancel visit')->assertSee('Reschedule');
        $this->delete($url)->assertRedirect(route('tenant.dashboard'));
        $this->delete($url)->assertConflict();

        $this->assertSame('cancelled', $visit->fresh()->status);
        Notification::assertSentToTimes($visit->listing->landlord, VisitRequestCancelled::class, 1);
        $this->get(route('tenant.dashboard'))->assertSee('Cancelled')->assertDontSee('Cancel visit');
        $this->actingAs($visit->listing->landlord)
            ->patch(route('landlord.visit-requests.update', $visit), ['status' => 'confirmed'])
            ->assertSessionHasErrors('visit');
        $this->assertSame('cancelled', $visit->fresh()->status);
    }

    public function test_tenant_can_reschedule_and_the_landlord_must_confirm_again(): void
    {
        Notification::fake();
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => '2027-01-06 10:00:00']);
        $url = route('tenant.visit-requests.update', $visit);

        $this->actingAs($visit->tenant)->get(route('tenant.visit-requests.edit', $visit))->assertOk()->assertSee('Jan 6, 2027 10:00 AM');
        $this->patch($url, ['requested_at' => '2027-01-06T10:00'])->assertSessionHasErrors('requested_at');
        $this->patch($url, ['requested_at' => '2027-01-01T10:00'])->assertSessionHasErrors('requested_at');
        $this->patch($url, ['requested_at' => '2027-01-07T14:00'])->assertRedirect(route('tenant.dashboard'));

        $this->assertSame(['pending', '2027-01-07 14:00'], [$visit->fresh()->status, $visit->fresh()->requested_at->format('Y-m-d H:i')]);
        Notification::assertSentTo(
            $visit->listing->landlord,
            fn (VisitRequestRescheduled $notification): bool => $notification->previousTime === 'Jan 6, 2027 10:00 AM',
        );

        $landlordUrl = route('landlord.visit-requests.update', $visit);
        $this->actingAs($visit->listing->landlord)
            ->patch($landlordUrl, ['status' => 'confirmed', 'visit_time' => '2027-01-06 10:00'])->assertSessionHasErrors('visit');
        $this->assertSame('pending', $visit->fresh()->status);
        $this->patch($landlordUrl, ['status' => 'confirmed', 'visit_time' => '2027-01-07 14:00'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $visit->fresh()->status);
    }

    #[TestWith(['confirmed', '2027-01-03 10:00:00'])]
    #[TestWith(['declined', '2027-01-06 10:00:00'])]
    #[TestWith(['cancelled', '2027-01-06 10:00:00'])]
    public function test_finished_visits_cannot_be_changed(string $status, string $time): void
    {
        $visit = VisitRequest::factory()->create(['status' => $status, 'requested_at' => $time]);

        $this->actingAs($visit->tenant)->get(route('tenant.visit-requests.edit', $visit))->assertConflict();
        $this->patch(route('tenant.visit-requests.update', $visit), ['requested_at' => '2027-01-08T10:00'])->assertConflict();
        $this->delete(route('tenant.visit-requests.cancel', $visit))->assertConflict();
    }

    public function test_tenant_cannot_change_another_tenants_visit(): void
    {
        $visit = VisitRequest::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('tenant.visit-requests.edit', $visit))->assertNotFound();
        $this->patch(route('tenant.visit-requests.update', $visit), ['requested_at' => '2027-01-08T10:00'])->assertNotFound();
        $this->delete(route('tenant.visit-requests.cancel', $visit))->assertNotFound();
    }

    public function test_landlord_sets_visiting_hours_and_can_clear_them(): void
    {
        $listing = Listing::factory()->create();
        $url = route('landlord.listings.visiting-hours.update', $listing);

        $this->actingAs($listing->landlord)->get(route('landlord.listings.visiting-hours.edit', $listing))->assertOk()->assertSee('Monday');
        $this->put($url, ['hours' => $this->hours([1 => ['09:00', '12:00'], 0 => ['13:00', '14:00']])])->assertSessionHasNoErrors();
        $this->assertSame([0, 1], $listing->visitingHours()->pluck('weekday')->all());
        $this->assertSame('approved', $listing->fresh()->status);
        $this->put($url, ['hours' => $this->hours([])])->assertSessionHasNoErrors();
        $this->assertSame(0, $listing->visitingHours()->count());
    }

    #[TestWith(['12:00', '09:00', 'hours.1.ends_at'])]
    #[TestWith(['09:00', '09:30', 'hours.1.ends_at'])]
    #[TestWith(['23:30', '23:59', 'hours.1.ends_at'])]
    #[TestWith(['nine', '12:00', 'hours.1.starts_at'])]
    #[TestWith(['', '12:00', 'hours.1.starts_at'])]
    public function test_invalid_visiting_hours_are_rejected(string $startsAt, string $endsAt, string $field): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->landlord)
            ->put(route('landlord.listings.visiting-hours.update', $listing), ['hours' => $this->hours([1 => [$startsAt, $endsAt]])])
            ->assertSessionHasErrors($field);
        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->put(route('landlord.listings.visiting-hours.update', $listing), ['hours' => $this->hours([])])->assertForbidden();
    }

    public function test_tenant_can_pick_only_open_times(): void
    {
        $listing = $this->listingOpenOnMondays();
        VisitRequest::factory()->for($listing)->create(['status' => 'confirmed', 'requested_at' => '2027-01-04 11:00:00']);
        VisitRequest::factory()->for($listing)->create(['status' => 'cancelled', 'requested_at' => '2027-01-11 09:00:00']);
        $tenant = User::factory()->create();

        $slots = $this->actingAs($tenant)->get(route('listings.show', $listing->slug))
            ->assertOk()->assertSee('Open visit times')->viewData('visitSlots');
        $this->assertSame(
            ['2027-01-11 09:00', '2027-01-11 10:00', '2027-01-11 11:00'],
            $slots->flatten()->map->format('Y-m-d H:i')->all(),
        );

        foreach (['2027-01-04T11:00', '2027-01-05T10:00', '2027-01-11T10:30', '2027-01-18T10:00'] as $closedTime) {
            $this->post(route('tenant.visit-requests.store', $listing), $this->visit($closedTime))->assertSessionHasErrors('requested_at');
        }
    }

    public function test_a_time_cannot_be_booked_twice_or_by_the_same_tenant_again(): void
    {
        $listing = $this->listingOpenOnMondays();
        $url = route('tenant.visit-requests.store', $listing);
        $tenant = User::factory()->create();

        $this->actingAs($tenant)->post($url, $this->visit('2027-01-11T10:00'))->assertSessionHasNoErrors();
        $this->post($url, $this->visit('2027-01-11T11:00'))->assertSessionHasErrors('requested_at');
        $this->actingAs(User::factory()->create())->post($url, $this->visit('2027-01-11T10:00'))->assertSessionHasErrors('requested_at');
        $this->assertSame(1, $listing->visitRequests()->count());

        $visit = $listing->visitRequests()->sole();
        $this->actingAs($tenant)->patch(route('tenant.visit-requests.update', $visit), ['requested_at' => '2027-01-11T11:00'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2027-01-11 11:00', $visit->fresh()->requested_at->format('Y-m-d H:i'));
    }

    private function listingOpenOnMondays(): Listing
    {
        $listing = Listing::factory()->create();
        $listing->visitingHours()->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '12:00']);

        return $listing;
    }

    /**
     * @param  array<int, array{string, string}>  $openDays
     * @return array<int, array<string, string>>
     */
    private function hours(array $openDays): array
    {
        return collect(range(0, 6))->mapWithKeys(fn (int $weekday): array => [
            $weekday => isset($openDays[$weekday])
                ? ['is_open' => '1', 'starts_at' => $openDays[$weekday][0], 'ends_at' => $openDays[$weekday][1]]
                : ['starts_at' => '09:00', 'ends_at' => '17:00'],
        ])->all();
    }

    /**
     * @return array<string, string>
     */
    private function visit(string $time): array
    {
        return ['requested_at' => $time, 'visit_privacy_consent' => '1'];
    }
}
