<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RoleChangeTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['tenant'])]
    #[TestWith(['admin'])]
    public function test_listings_are_hidden_while_their_owner_is_not_a_landlord(string $role): void
    {
        $listing = Listing::factory()->has(Room::factory())->create(['is_featured' => true]);
        $tenant = User::factory()->create();
        $tenant->favoriteListings()->attach($listing);

        $this->changeRole($listing->landlord, $role);

        $this->actingAs($tenant)->get(route('listings.show', $listing->slug))->assertNotFound();
        foreach (['home', 'listings.search', 'sitemap', 'tenant.favorites.index'] as $routeName) {
            $this->get(route($routeName))->assertOk()->assertDontSee($listing->slug);
        }

        $this->changeRole($listing->landlord, 'landlord');

        $this->actingAs($tenant)->get(route('listings.show', $listing->slug))->assertOk();
        $this->get(route('listings.search'))->assertSee($listing->slug);
    }

    public function test_landlord_visits_are_cancelled_and_tenants_are_told(): void
    {
        Notification::fake();
        $listing = Listing::factory()->create();
        $upcoming = VisitRequest::factory()->for($listing)->create(['status' => 'confirmed']);
        $past = VisitRequest::factory()->for($listing)->attended()->create();
        $elsewhere = VisitRequest::factory()->create(['status' => 'confirmed']);

        $this->changeRole($listing->landlord, 'landlord');
        $this->assertSame('confirmed', $upcoming->fresh()->status);

        $this->changeRole($listing->landlord, 'tenant');

        $this->assertSame(['cancelled', 'confirmed', 'confirmed'], [$upcoming->fresh()->status, $past->fresh()->status, $elsewhere->fresh()->status]);
        Notification::assertSentTo($upcoming->tenant, VisitRequestCancelled::class);
        Notification::assertCount(1);
    }

    public function test_tenant_visits_are_cancelled_and_the_landlord_is_told(): void
    {
        Notification::fake();
        $visit = VisitRequest::factory()->create();

        $this->changeRole($visit->tenant, 'landlord');

        $this->assertSame('cancelled', $visit->fresh()->status);
        Notification::assertSentTo($visit->listing->landlord, VisitRequestCancelled::class);
    }

    public function test_former_landlord_listing_cannot_be_approved(): void
    {
        $listing = Listing::factory()->has(Room::factory())->create(['status' => 'pending']);
        $this->changeRole($listing->landlord, 'tenant');

        $this->get(route('admin.listings.index'))->assertOk()->assertDontSee($listing->title);
        $this->assertSame(0, $this->get(route('admin.dashboard'))->viewData('pendingListingCount'));
        $this->post(route('admin.listings.approve', $listing))->assertConflict();
        $this->assertSame('pending', $listing->fresh()->status);
    }

    public function test_former_landlord_loses_access_to_tenant_messages(): void
    {
        Notification::fake();
        $inquiry = Inquiry::factory()->create();
        $landlord = $inquiry->listing->landlord;
        $this->actingAs($landlord)->get(route('inquiries.show', $inquiry))->assertOk();

        $this->changeRole($landlord, 'tenant');

        $this->actingAs($landlord->fresh())->get(route('inquiries.show', $inquiry))->assertForbidden();
        $this->actingAs($inquiry->tenant)->get(route('inquiries.show', $inquiry))->assertOk();
        $this->post(route('inquiries.replies.store', $inquiry), ['message' => 'Hello?'])->assertSessionHasErrors('message');
        Notification::assertNothingSent();
    }

    public function test_account_pages_still_link_to_public_listings(): void
    {
        $visit = VisitRequest::factory()->create();
        Inquiry::factory()->for($visit->listing)->for($visit->tenant, 'tenant')->create();
        $url = route('listings.show', $visit->listing->slug);

        $this->actingAs($visit->tenant)->get(route('tenant.dashboard'))->assertSee($url)->assertDontSee('This listing is not public right now.');
        $this->get(route('tenant.inquiries.index'))->assertSee($url)->assertDontSee('This listing is not public right now.');
        $this->actingAs($visit->listing->landlord)->get(route('landlord.listings.index'))->assertDontSee('Preview');
    }

    private function changeRole(User $user, string $role): void
    {
        $this->actingAs(User::query()->firstWhere('email', 'boss@example.com') ?? User::factory()->create(['role' => 'admin', 'email' => 'boss@example.com']))
            ->patch(route('admin.users.role.update', $user), ['role' => $role])
            ->assertRedirect();
        $this->assertSame($role, $user->fresh()->role);
    }
}
