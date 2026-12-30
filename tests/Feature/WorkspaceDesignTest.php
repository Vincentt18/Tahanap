<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\WorkspaceMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_counts_only_what_waits_for_each_person(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        $tenant = User::factory()->create();
        $answered = Inquiry::factory()->for($listing)->for($tenant, 'tenant')->create(['status' => 'replied']);
        InquiryReply::factory()->for($answered)->for($landlord, 'author')->create();
        Inquiry::factory()->for($listing)->create();
        VisitRequest::factory()->for($listing)->create();
        Inquiry::factory()->create();
        VisitRequest::factory()->create();
        Listing::factory()->create(['status' => 'pending']);
        ListingReport::factory()->for($listing)->create();
        LandlordVerification::factory()->create();
        $menuCounts = fn (User $user): array => array_filter(array_column(app(WorkspaceMenu::class)->for($user), 'count', 'route'));

        $this->assertSame(['landlord.inquiries.index' => 2], $menuCounts($landlord));
        $this->assertSame(['tenant.inquiries.index' => 1], $menuCounts($tenant));
        $this->assertSame(
            ['admin.listings.index' => 1, 'admin.reports.index' => 1, 'admin.verifications.index' => 1],
            $menuCounts(User::factory()->create(['role' => 'admin'])),
        );
    }

    public function test_every_page_in_each_menu_opens_and_is_marked_as_the_current_page(): void
    {
        foreach (['tenant', 'landlord', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);
            foreach (app(WorkspaceMenu::class)->for($user) as $item) {
                $response = $this->followingRedirects()->get(route($item['route']))->assertOk();
                if ($item['patterns'] !== []) {
                    $response->assertSee('aria-current="page"', false);
                }
            }
        }
    }

    public function test_approval_queue_shows_the_chosen_listing_or_the_first_one(): void
    {
        $older = Listing::factory()->create(['status' => 'pending', 'created_at' => now()->subDay()]);
        Room::factory()->for($older)->create();
        $newer = Listing::factory()->create(['status' => 'pending']);
        $approved = Listing::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.listings.index', ['listing' => $older->id]))
            ->assertViewHas('selectedListing', fn (Listing $listing): bool => $listing->is($older))
            ->assertSee(route('admin.listings.approve', $older))
            ->assertSee(route('admin.listings.reject', $older))
            ->assertDontSee(route('admin.listings.reject', $newer));
        $this->get(route('admin.listings.index'))
            ->assertViewHas('selectedListing', fn (Listing $listing): bool => $listing->is($newer))
            ->assertSee('Approval is available after room details are added.')
            ->assertDontSee(route('admin.listings.approve', $newer));
        $this->get(route('admin.listings.index', ['listing' => $approved->id]))
            ->assertViewHas('hasChosenListing', false)
            ->assertDontSee($approved->title);
    }

    public function test_approval_feedback_errors_are_shown_next_to_the_chosen_listing(): void
    {
        Listing::factory()->create(['status' => 'pending']);
        $listing = Listing::factory()->create(['status' => 'pending', 'created_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->from(route('admin.listings.index', ['listing' => $listing->id]))
            ->followingRedirects()
            ->post(route('admin.listings.reject', $listing), ['rejection_reason' => 'Short'])
            ->assertViewHas('selectedListing', fn (Listing $selected): bool => $selected->is($listing))
            ->assertSee('at least 10 characters');
    }

    public function test_admin_dashboard_lists_the_oldest_waiting_items_and_recent_actions(): void
    {
        $listing = Listing::factory()->create(['title' => 'Reported house']);
        ListingReport::factory()->for($listing)->create(['created_at' => now()->subDays(3)]);
        ListingReport::factory()->for($listing)->create(['status' => 'resolved', 'created_at' => now()->subWeek()]);
        LandlordVerification::factory()->create(['created_at' => now()->subDays(2)]);
        Listing::factory()->count(6)->create(['status' => 'pending', 'created_at' => now()->subDay()]);
        AdminAction::factory()->create(['subject' => 'First subject']);
        AdminAction::factory()->count(6)->create(['subject' => 'Later subject']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Later subject')
            ->assertDontSee('First subject');

        $labels = $response->viewData('waitingItems')->pluck('label')->all();
        $this->assertSame(['Open report', 'Landlord to verify', ...array_fill(0, 4, 'Listing to review')], $labels);
    }

    public function test_conversation_page_lists_only_the_persons_own_conversations(): void
    {
        $inquiry = Inquiry::factory()->create();
        $sameTenant = Inquiry::factory()->for($inquiry->tenant, 'tenant')->create();
        $sameLandlord = Inquiry::factory()->for($inquiry->listing)->create();
        Inquiry::factory()->create();
        $url = route('inquiries.show', $inquiry);

        $forTenant = $this->actingAs($inquiry->tenant)->get($url)->assertOk()->viewData('conversations');
        $forLandlord = $this->actingAs($inquiry->listing->landlord)->get($url)->assertOk()->viewData('conversations');

        $this->assertEqualsCanonicalizing([$inquiry->id, $sameTenant->id], $forTenant->modelKeys());
        $this->assertEqualsCanonicalizing([$inquiry->id, $sameLandlord->id], $forLandlord->modelKeys());
    }

    public function test_next_visit_has_directions_and_links_only_to_a_public_listing(): void
    {
        $tenant = User::factory()->create();
        $visit = VisitRequest::factory()->for($tenant, 'tenant')->create(['status' => 'confirmed']);
        $listing = $visit->listing;

        $this->actingAs($tenant)->get(route('tenant.dashboard'))
            ->assertSee($listing->address)
            ->assertSee("destination={$listing->latitude},{$listing->longitude}", false)
            ->assertSee('View listing');
        $listing->update(['paused_at' => now()]);
        $this->get(route('tenant.dashboard'))->assertSee('Get directions')->assertDontSee('View listing');
    }

    public function test_home_puts_schools_with_the_most_rooms_nearby_first(): void
    {
        ReferencePoint::factory()->create(['name' => 'Alpha College', 'type' => 'college']);
        $busySchool = ReferencePoint::factory()->create(['name' => 'Zeta College', 'type' => 'college']);
        ReferencePoint::factory()->create(['type' => 'factory']);
        ReferencePoint::factory()->create(['type' => 'college', 'is_active' => false]);
        $busySchool->walkingRoutes()->sync([Listing::factory()->create()->id => ['meters' => 300]]);

        $schools = $this->get(route('home'))->assertOk()->assertSee('Popular schools')->viewData('schools');

        $this->assertSame(['Zeta College', 'Alpha College'], $schools->pluck('name')->all());
    }

    public function test_listing_cards_show_beds_who_can_stay_and_curfew(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 2, 'gender_policy' => 'women_only', 'curfew' => '22:00:00', 'monthly_rent' => 3500]);

        $this->get(route('listings.search'))
            ->assertSeeInOrder(['₱3,500', '2 beds left', 'Women only', 'Curfew 10:00 PM']);
    }

    public function test_landlord_listing_rows_show_rent_free_beds_and_views(): void
    {
        $listing = Listing::factory()->create(['view_count' => 12]);
        Room::factory()->for($listing)->create(['room_type' => 'shared', 'capacity' => 4, 'occupied_beds' => 1, 'monthly_rent' => 2800]);
        Room::factory()->for($listing)->create(['room_type' => 'private', 'monthly_rent' => 5000]);
        Listing::factory()->for($listing->landlord, 'landlord')->create();

        $this->actingAs($listing->landlord)->get(route('landlord.listings.index'))
            ->assertSee('From ₱2,800')
            ->assertSee('3 free beds')
            ->assertSee('12 views')
            ->assertSee('No rooms yet');
    }

    public function test_profile_opens_on_the_tab_that_has_an_error(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('profile.edit'))->assertViewIs('profile.edit')->assertSee("tab: 'details'", false);
        $this->from(route('profile.edit'))->followingRedirects()
            ->put(route('password.update'), ['current_password' => 'wrong', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])
            ->assertSee("tab: 'security'", false);
        $this->from(route('profile.edit'))->followingRedirects()
            ->delete(route('profile.destroy'), ['password' => 'wrong'])
            ->assertSee("tab: 'delete'", false);
    }
}
