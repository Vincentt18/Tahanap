<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitDisagreementSettled;
use App\Notifications\VisitMarkedAsMissed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VisitAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_review_only_after_saying_they_went(): void
    {
        $visit = VisitRequest::factory()->attended()->create(['tenant_attended' => null]);
        $listingUrl = route('listings.show', $visit->listing->slug);

        $this->actingAs($visit->tenant)->get($listingUrl)->assertSee('Did you go to this visit?')->assertDontSee('Save review');
        $this->get(route('tenant.dashboard'))->assertSee('Did you go to this visit?')->assertDontSee('Review your visit');
        $this->post(route('tenant.reviews.store', $visit->listing->slug), ['review_rating' => 5])->assertForbidden();

        $this->patch(route('visit-requests.attendance', $visit), ['attended' => 0])->assertSessionHasNoErrors();
        $this->get($listingUrl)->assertDontSee('Save review');

        $this->patch(route('visit-requests.attendance', $visit), ['attended' => 1])->assertRedirect($listingUrl.'#reviews');
        $this->get($listingUrl)->assertSee('Save review')->assertDontSee('Did you go to this visit?');
        $this->get(route('tenant.dashboard'))->assertSee('Review your visit');
    }

    public function test_landlord_answer_blocks_the_review_until_an_admin_decides(): void
    {
        Notification::fake();
        $visit = VisitRequest::factory()->attended()->create(['tenant_attended' => null]);

        $this->actingAs($visit->listing->landlord)->get(route('landlord.inquiries.index'))->assertSee('Did the tenant come to this visit?')->assertDontSee('Save response');
        $this->patch(route('visit-requests.attendance', $visit), ['attended' => 0])->assertSessionHasNoErrors();
        $this->patch(route('visit-requests.attendance', $visit), ['attended' => 0]);
        Notification::assertSentToTimes($visit->tenant, VisitMarkedAsMissed::class, 1);

        $this->actingAs($visit->tenant)->patch(route('visit-requests.attendance', $visit), ['attended' => 1]);
        $this->assertFalse($visit->tenant->hasVisited($visit->listing));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('visit disagreement');
        $this->get(route('admin.visits.index'))->assertSee($visit->listing->title)->assertSee($visit->tenant->email);
        $this->patch(route('admin.visits.update', $visit), ['took_place' => 1])->assertRedirect(route('admin.visits.index'));

        $this->assertTrue($visit->tenant->hasVisited($visit->listing));
        Notification::assertSentTo([$visit->tenant, $visit->listing->landlord], VisitDisagreementSettled::class);
        $this->get(route('admin.visits.index'))->assertSee('No visit disagreements to check.');
        $this->patch(route('admin.visits.update', $visit), ['took_place' => 0])->assertConflict();
        $this->actingAs($visit->tenant)->patch(route('visit-requests.attendance', $visit), ['attended' => 0])->assertConflict();
    }

    #[TestWith([false, 0])]
    #[TestWith([true, 1])]
    public function test_deciding_that_a_visit_did_not_happen_removes_the_review_without_another_visit(bool $hasOtherVisit, int $reviewCount): void
    {
        $visit = VisitRequest::factory()->attended()->create(['landlord_attended' => false]);
        Review::factory()->for($visit->listing)->for($visit->tenant, 'author')->create(['comment' => 'Never been there']);
        if ($hasOtherVisit) {
            VisitRequest::factory()->attended()->for($visit->listing)->for($visit->tenant, 'tenant')->create();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.visits.update', $visit), ['took_place' => 0])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', $reviewCount);
        $this->assertSame(! $hasOtherVisit, str_contains(AdminAction::query()->sole()->details, 'Never been there'));
    }

    public function test_only_the_two_people_of_a_past_confirmed_visit_can_answer(): void
    {
        $visit = VisitRequest::factory()->attended()->create(['tenant_attended' => null]);
        $url = route('visit-requests.attendance', $visit);

        $this->patch($url, ['attended' => 1])->assertRedirect(route('login'));
        foreach (['tenant', 'landlord', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->patch($url, ['attended' => 1])->assertForbidden();
        }
        $this->actingAs($visit->tenant)->patch($url)->assertSessionHasErrors('attended');
        $this->patch(route('admin.visits.update', $visit), ['took_place' => 1])->assertForbidden();

        $visit->update(['requested_at' => now()->addHour()]);
        $this->patch($url, ['attended' => 1])->assertConflict();
        $visit->update(['requested_at' => now()->subHour(), 'status' => 'pending']);
        $this->patch($url, ['attended' => 1])->assertConflict();
        $this->assertNull($visit->fresh()->tenant_attended);
    }

    public function test_tenant_must_remove_their_review_before_saying_they_did_not_go(): void
    {
        $visit = VisitRequest::factory()->attended()->create();
        Review::factory()->for($visit->listing)->for($visit->tenant, 'author')->create();

        $this->actingAs($visit->tenant)->from(route('tenant.dashboard'))->followingRedirects()
            ->patch(route('visit-requests.attendance', $visit), ['attended' => 0])
            ->assertSee('Remove your review of this place first.');

        $this->assertTrue($visit->fresh()->tenant_attended);
    }

    public function test_a_visit_to_a_hidden_listing_can_still_be_answered(): void
    {
        $visit = VisitRequest::factory()->attended()
            ->for(Listing::factory()->state(['paused_at' => now()]))->create(['tenant_attended' => null]);

        $this->actingAs($visit->tenant)->from(route('tenant.dashboard'))
            ->patch(route('visit-requests.attendance', $visit), ['attended' => 1])->assertRedirect(route('tenant.dashboard'));
    }
}
