<?php

namespace Tests\Feature;

use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\MoveIn;
use App\Models\PlaceSuggestion;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\PersonalData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_downloads_their_own_data_and_nobody_elses(): void
    {
        $tenant = User::factory()->create(['name' => 'Ana <b>Cruz</b>']);
        $inquiry = Inquiry::factory()->for($tenant, 'tenant')->create(['message' => 'Is the corner room free?']);
        InquiryReply::factory()->for($inquiry)->for($inquiry->listing->landlord, 'author')->create(['message' => 'Yes, it is.']);
        VisitRequest::factory()->for($tenant, 'tenant')->create(['message' => 'I will bring my sister.']);
        Review::factory()->for($tenant, 'author')->create(['comment' => 'Quiet at night.']);
        $tenant->favoriteListings()->attach(Listing::factory()->create(['title' => 'Saved house']));
        $tenant->savedSearches()->create(['name' => 'Near school', 'filters' => ['max_rent' => 4000]]);
        ListingReport::factory()->for($tenant, 'reporter')->create(['details' => 'Fake photos here.']);
        PlaceSuggestion::factory()->for($tenant, 'suggestedBy')->create(['name' => 'Night School']);
        MoveIn::factory()->for($tenant, 'tenant')->create();
        ConversationReport::factory()->for($tenant, 'reportedUser')->create(['details' => 'A report about this person.']);
        Inquiry::factory()->create(['message' => 'A message from someone else']);

        $response = $this->actingAs($tenant)->post(route('profile.download'), ['download_password' => 'password'])->assertOk();

        $this->assertStringStartsWith('attachment; filename="tahanap-data-', $response->headers->get('Content-Disposition'));
        $response->assertSee('Ana &lt;b&gt;Cruz&lt;/b&gt;', false)->assertDontSee('<b>Cruz', false)
            ->assertSeeInOrder(['Is the corner room free?', 'Yes, it is.', 'I will bring my sister.', 'Quiet at night.', 'Saved house', 'Near school', 'max_rent=4000', 'Fake photos here.', 'Night School'])
            ->assertDontSee('A report about this person.')
            ->assertDontSee('A message from someone else')
            ->assertDontSee($tenant->password);
    }

    public function test_landlord_download_includes_listings_and_received_messages(): void
    {
        $listing = Listing::factory()->create(['title' => 'Casa Luna']);
        Room::factory()->for($listing)->create(['name' => 'Corner room']);
        Inquiry::factory()->for($listing)->create(['message' => 'Do you allow pets?']);

        $this->actingAs($listing->landlord)->post(route('profile.download'), ['download_password' => 'password'])
            ->assertOk()
            ->assertSeeInOrder(['Casa Luna', 'Corner room', 'Do you allow pets?']);
    }

    public function test_download_needs_the_right_password(): void
    {
        $this->post(route('profile.download'), ['download_password' => 'password'])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->from(route('profile.edit'))->followingRedirects()
            ->post(route('profile.download'), ['download_password' => 'wrong'])
            ->assertSee("tab: 'details'", false)
            ->assertSee('The password is incorrect.');
    }

    public function test_every_section_keeps_its_own_name_in_filipino(): void
    {
        $user = User::factory()->create();
        $english = app(PersonalData::class)->for($user);
        app()->setLocale('fil');

        $filipino = app(PersonalData::class)->for($user);

        $this->assertCount(count($english), $filipino);
        $this->assertCount(count(array_values($english)[0][0]), array_values($filipino)[0][0]);
    }
}
