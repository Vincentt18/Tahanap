<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UserFriendlyDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_dashboard_shows_the_next_visit_new_replies_and_saved_rooms(): void
    {
        $tenant = User::factory()->create();
        $inquiry = Inquiry::factory()->for($tenant, 'tenant')->create();
        InquiryReply::factory()->for($inquiry)->for($inquiry->listing->landlord, 'author')->create();
        VisitRequest::factory()->for($tenant, 'tenant')->create(['requested_at' => now()->subDay(), 'status' => 'confirmed']);
        VisitRequest::factory()->for($tenant, 'tenant')->create(['requested_at' => now()->addDay(), 'status' => 'cancelled']);
        $nextVisit = VisitRequest::factory()->for($tenant, 'tenant')->create(['requested_at' => now()->addDays(3), 'status' => 'confirmed']);
        VisitRequest::factory()->for($tenant, 'tenant')->create(['requested_at' => now()->addDays(5)]);
        $tenant->favoriteListings()->attach([
            Listing::factory()->create()->id,
            Listing::factory()->create(['status' => 'pending'])->id,
        ]);

        $this->actingAs($tenant)->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertViewHas('nextVisit', fn (VisitRequest $visit): bool => $visit->is($nextVisit))
            ->assertViewHas('newReplyCount', 1)
            ->assertViewHas('savedCount', 1);
    }

    public function test_reply_stays_new_until_the_other_person_opens_the_conversation(): void
    {
        $inquiry = Inquiry::factory()->create();
        $tenant = $inquiry->tenant;
        $landlord = $inquiry->listing->landlord;
        InquiryReply::factory()->for($inquiry)->for($landlord, 'author')->create();

        $this->actingAs($landlord)->get(route('inquiries.show', $inquiry))->assertOk();
        $this->get(route('landlord.dashboard'))->assertViewHas('newReplyCount', 0);
        $this->actingAs($tenant)->get(route('tenant.inquiries.index'))->assertSee('New reply');
        $this->get(route('inquiries.show', $inquiry))->assertOk();
        $this->get(route('tenant.inquiries.index'))->assertDontSee('New reply');

        InquiryReply::factory()->for($inquiry)->for($tenant, 'author')->create();
        $this->get(route('tenant.dashboard'))->assertViewHas('newReplyCount', 0);
        $this->actingAs($landlord)->get(route('landlord.dashboard'))->assertViewHas('newReplyCount', 1);
        $this->get(route('landlord.inquiries.index'))->assertSee('New reply');
        $this->get(route('inquiries.show', $inquiry));
        $this->get(route('landlord.inquiries.index'))->assertDontSee('New reply');
    }

    public function test_messages_page_lists_only_the_tenants_own_inquiries_with_new_replies_first(): void
    {
        $tenant = User::factory()->create();
        $answered = Inquiry::factory()->for($tenant, 'tenant')->create(['message' => 'Older question', 'created_at' => now()->subWeek()]);
        InquiryReply::factory()->for($answered)->for($answered->listing->landlord, 'author')->create();
        Inquiry::factory()->for($tenant, 'tenant')->create(['message' => 'Newer question']);
        Inquiry::factory()->create(['message' => 'Question from someone else']);

        $this->actingAs($tenant)->get(route('tenant.inquiries.index'))
            ->assertSeeInOrder(['Older question', 'Newer question'])
            ->assertDontSee('Question from someone else');
        $this->actingAs($answered->listing->landlord)->get(route('tenant.inquiries.index'))->assertForbidden();
    }

    public function test_landlord_dashboard_counts_only_their_own_waiting_work(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();
        $listing->photos()->create(['path' => 'listings/1/a.webp', 'kind' => 'image']);
        $withoutPhotos = Listing::factory()->for($landlord, 'landlord')->create();
        $withoutPhotos->photos()->create(['path' => 'listings/2/tour.webp', 'kind' => 'panorama']);
        Inquiry::factory()->for($listing)->create();
        Inquiry::factory()->for($listing)->create(['status' => 'closed']);
        Inquiry::factory()->create();
        VisitRequest::factory()->for($listing)->create();
        VisitRequest::factory()->for($listing)->create(['status' => 'confirmed']);
        VisitRequest::factory()->for($listing)->create(['requested_at' => now()->subDay()]);
        VisitRequest::factory()->create();

        $this->actingAs($landlord)->get(route('landlord.dashboard'))
            ->assertOk()
            ->assertViewHas('newInquiryCount', 1)
            ->assertViewHas('visitsToConfirmCount', 1)
            ->assertViewHas('listingsWithoutPhotosCount', 1)
            ->assertSee(route('landlord.listings.edit', $withoutPhotos).'#photos');
    }

    public function test_admin_dashboard_counts_what_needs_review(): void
    {
        $listing = Listing::factory()->create();
        Listing::factory()->count(2)->create(['status' => 'pending']);
        ListingReport::factory()->for($listing)->create();
        ListingReport::factory()->for($listing)->create(['status' => 'dismissed']);
        LandlordVerification::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('pendingListingCount', 2)
            ->assertViewHas('openReportCount', 1)
            ->assertViewHas('pendingVerificationCount', 1);
    }

    public function test_active_filters_are_shown_and_each_can_be_removed_without_breaking_the_search(): void
    {
        $place = ReferencePoint::factory()->create(['name' => 'City College', 'is_active' => true]);
        $filters = ['reference_point_id' => $place->id, 'walking_minutes' => 10, 'sort' => 'distance', 'max_rent' => 5000, 'utilities' => ['water', 'wi-fi'], 'curfew' => '22:00'];

        $tags = $this->get(route('listings.search', $filters))->assertOk()->viewData('filterTags');

        $this->assertSame(
            ['Near City College', 'Up to 10 minutes’ walk', 'Up to ₱5,000', 'Curfew 10:00 PM or later', 'Water', 'Wi-Fi'],
            array_column($tags, 'label'),
        );
        $this->assertSame(['max_rent', 'utilities', 'curfew'], array_values(array_intersect(['reference_point_id', 'walking_minutes', 'sort', 'max_rent', 'utilities', 'curfew'], array_keys($tags[0]['query']))));
        $this->assertSame(['wi-fi'], $tags[4]['query']['utilities']);
        foreach ($tags as $tag) {
            $this->get(route('listings.search', $tag['query']))->assertOk()->assertSessionHasNoErrors();
        }
        $this->assertSame([], $this->get(route('listings.search', ['availability' => 'available', 'q' => '']))->viewData('filterTags'));
    }

    public function test_listing_page_shows_quick_facts_from_available_rooms(): void
    {
        $listing = Listing::factory()->create();
        Room::factory()->for($listing)->create(['gender_policy' => 'women_only', 'curfew' => '22:00:00']);
        Room::factory()->for($listing)->create(['gender_policy' => 'men_only', 'curfew' => null, 'is_available' => false]);
        $listing->amenities()->attach(Amenity::query()->firstOrCreate(['slug' => 'wi-fi'], ['name' => 'Wi-Fi', 'category' => 'utility']));

        $this->get(route('listings.show', $listing->slug))
            ->assertSeeInOrder(['1 room available', 'Women only', 'Curfew 10:00 PM', 'Wi-Fi', 'Photo gallery']);

        $listing->rooms()->update(['is_available' => true]);
        $this->get(route('listings.show', $listing->slug))
            ->assertSeeInOrder(['2 rooms available', 'Who can stay varies by room', 'Curfew varies by room', 'Photo gallery']);
    }

    public function test_contact_bar_is_only_for_people_who_can_contact_the_landlord(): void
    {
        $listing = Listing::factory()->create();
        $url = route('listings.show', $listing->slug);

        $this->get($url)->assertSee('data-contact-bar', false)->assertSee('id="contact"', false);
        $this->actingAs(User::factory()->unverified()->create())->get($url)->assertSee('data-contact-bar', false)->assertSee('id="contact"', false);
        $this->actingAs(User::factory()->create())->get($url)->assertSee('data-contact-bar', false)->assertSee('id="contact"', false);
        $this->actingAs($listing->landlord)->get($url)->assertDontSee('data-contact-bar', false);
    }

    public function test_every_role_has_a_working_phone_menu(): void
    {
        foreach ([null, 'tenant', 'landlord', 'admin'] as $role) {
            if ($role !== null) {
                $this->actingAs(User::factory()->create(['role' => $role]));
            }
            $html = $this->get(route('home'))->assertOk()->getContent();
            preg_match('/<nav data-bottom-nav.*?<\/nav>/s', $html, $menu);
            preg_match_all('/href="([^"]+)"/', $menu[0] ?? '', $links);

            $this->assertCount(4, $links[1]);
            foreach ($links[1] as $link) {
                $this->followingRedirects()->get($link)->assertOk();
            }
        }
    }

    public function test_sign_up_choice_can_be_preselected_and_ignores_other_roles(): void
    {
        $checked = fn (string $url): string => preg_match('/value="(\w+)" required checked/', (string) preg_replace('/\s+/', ' ', $this->get($url)->getContent()), $match) ? $match[1] : '';

        $this->assertSame('tenant', $checked(route('register')));
        $this->assertSame('landlord', $checked(route('register', ['role' => 'landlord'])));
        $this->assertSame('tenant', $checked(route('register', ['role' => 'admin'])));
    }

    public function test_site_can_be_added_to_the_home_screen(): void
    {
        $manifest = json_decode(File::get(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->get(route('home'))->assertSee('rel="manifest"', false)->assertSee('site.webmanifest');
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
    }

    public function test_every_page_that_can_ask_for_confirmation_has_the_styled_dialog(): void
    {
        foreach (['home', 'login'] as $routeName) {
            $this->get(route($routeName))->assertOk()->assertSee('data-confirm-dialog', false);
        }

        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->get(route('landlord.listings.index'))->assertOk()->assertSee('data-confirm-dialog', false);
    }

    public function test_delete_account_dialog_opens_again_after_a_wrong_password(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'tenant']));

        $this->get(route('profile.edit'))->assertSee('if (false) $el.showModal()', false);
        $this->from(route('profile.edit'))->followingRedirects()
            ->delete(route('profile.destroy'), ['password' => 'wrong'])
            ->assertSee('if (true) $el.showModal()', false);
    }
}
