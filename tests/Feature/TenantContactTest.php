<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_submit_an_inquiry_and_visit_request_with_consent(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create(['status' => 'approved']);
        $room = Room::factory()->for($listing)->create(['is_available' => true]);
        $listingUrl = route('listings.show', $listing->slug);

        $this->actingAs($tenant)
            ->get($listingUrl)
            ->assertOk()
            ->assertSee('id="inquiry-form"', false)
            ->assertSee('id="visit-form"', false);

        $this->actingAs($tenant)
            ->from($listingUrl)
            ->post(route('tenant.inquiries.store', $listing), [
                'inquiry_room_id' => $room->id,
                'inquiry_message' => 'Could you share more about the kitchen access?',
                'inquiry_privacy_consent' => '1',
            ])
            ->assertRedirect($listingUrl);

        $inquiry = Inquiry::query()->sole();
        $this->assertSame($tenant->id, $inquiry->user_id);
        $this->assertSame($listing->id, $inquiry->listing_id);
        $this->assertSame($room->id, $inquiry->room_id);
        $this->assertSame('new', $inquiry->status);
        $this->assertNotNull($inquiry->consent_at);

        $requestedAt = now()->addDay()->format('Y-m-d\TH:i');
        $this->from($listingUrl)
            ->post(route('tenant.visit-requests.store', $listing), [
                'visit_room_id' => $room->id,
                'requested_at' => $requestedAt,
                'visit_message' => 'I can visit after class.',
                'visit_privacy_consent' => '1',
            ])
            ->assertRedirect($listingUrl);

        $visitRequest = VisitRequest::query()->sole();
        $this->assertSame($tenant->id, $visitRequest->user_id);
        $this->assertSame($listing->id, $visitRequest->listing_id);
        $this->assertSame($room->id, $visitRequest->room_id);
        $this->assertSame('pending', $visitRequest->status);
        $this->assertNotNull($visitRequest->consent_at);

        $this->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSeeText('Your inquiries')
            ->assertSeeText('Your visit requests')
            ->assertSeeText('Could you share more about the kitchen access?')
            ->assertSeeText('Pending');
    }

    public function test_contact_forms_require_privacy_consent_and_a_room_from_the_listing(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);
        $otherListing = Listing::factory()->create(['status' => 'approved']);
        $otherRoom = Room::factory()->for($otherListing)->create();

        $this->actingAs($tenant)
            ->from(route('listings.show', $listing->slug))
            ->post(route('tenant.inquiries.store', $listing), [
                'inquiry_room_id' => $otherRoom->id,
                'inquiry_message' => 'Please tell me about the neighborhood.',
            ])
            ->assertSessionHasErrors(['inquiry_room_id', 'inquiry_privacy_consent']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_guest_cannot_send_inquiries_or_visit_requests(): void
    {
        $listing = Listing::factory()->create(['status' => 'approved']);

        $this->post(route('tenant.inquiries.store', $listing), [
            'inquiry_message' => 'Please tell me about the neighborhood.',
            'inquiry_privacy_consent' => '1',
        ])->assertRedirect(route('login'));

        $this->post(route('tenant.visit-requests.store', $listing), [
            'requested_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'visit_privacy_consent' => '1',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('inquiries', 0);
        $this->assertDatabaseCount('visit_requests', 0);
    }

    public function test_landlord_sees_and_updates_only_engagement_for_their_listings(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $ownedListing = Listing::factory()->for($landlord, 'landlord')->create(['title' => 'My listing']);
        $otherListing = Listing::factory()->for($otherLandlord, 'landlord')->create(['title' => 'Other listing']);
        $ownedInquiry = Inquiry::factory()->for($tenant, 'tenant')->for($ownedListing)->create();
        $otherInquiry = Inquiry::factory()->for($tenant, 'tenant')->for($otherListing)->create();
        $ownedVisit = VisitRequest::factory()->for($tenant, 'tenant')->for($ownedListing)->create();
        $otherVisit = VisitRequest::factory()->for($tenant, 'tenant')->for($otherListing)->create();

        $this->actingAs($landlord)
            ->get(route('landlord.inquiries.index'))
            ->assertOk()
            ->assertSeeText('My listing')
            ->assertDontSeeText('Other listing');

        $this->patch(route('landlord.inquiries.update', $ownedInquiry), ['status' => 'contacted'])
            ->assertRedirect(route('landlord.inquiries.index'));
        $this->assertDatabaseHas('inquiries', ['id' => $ownedInquiry->id, 'status' => 'contacted']);

        $this->patch(route('landlord.visit-requests.update', $ownedVisit), ['status' => 'confirmed'])
            ->assertRedirect(route('landlord.inquiries.index'));
        $this->assertDatabaseHas('visit_requests', ['id' => $ownedVisit->id, 'status' => 'confirmed']);

        $this->patch(route('landlord.inquiries.update', $otherInquiry), ['status' => 'closed'])
            ->assertForbidden();
        $this->patch(route('landlord.visit-requests.update', $otherVisit), ['status' => 'declined'])
            ->assertForbidden();
    }

    public function test_landlord_cannot_use_tenant_activity_dashboard(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);

        $this->actingAs($landlord)
            ->get(route('tenant.dashboard'))
            ->assertForbidden();
    }

    public function test_contact_requests_are_rate_limited_per_tenant(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);
        $payload = [
            'inquiry_message' => 'Please tell me about the neighborhood.',
            'inquiry_privacy_consent' => '1',
        ];

        $this->actingAs($tenant);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('tenant.inquiries.store', $listing), $payload)->assertRedirect();
        }

        $this->post(route('tenant.inquiries.store', $listing), $payload)->assertTooManyRequests();
    }

    public function test_visit_times_are_checked_against_philippine_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-15 05:00:00', 'UTC'));
        $tenant = User::factory()->create(['role' => 'tenant']);
        $listing = Listing::factory()->create(['status' => 'approved']);
        $url = route('tenant.visit-requests.store', $listing);

        $this->actingAs($tenant)
            ->get(route('listings.show', $listing->slug))
            ->assertOk()
            ->assertSee('min="2027-01-15T13:00"', false);
        $this->post($url, ['requested_at' => '2027-01-15T12:00', 'visit_privacy_consent' => '1'])
            ->assertSessionHasErrors('requested_at');
        $this->assertDatabaseCount('visit_requests', 0);

        $this->post($url, ['requested_at' => '2027-01-15T14:00', 'visit_privacy_consent' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2027-01-15 14:00', VisitRequest::query()->sole()->requested_at->format('Y-m-d H:i'));
    }
}
