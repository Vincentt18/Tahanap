<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_add_update_and_remove_a_review_after_a_confirmed_visit(): void
    {
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => now()->subHour()]);
        $listing = $visit->listing;
        $url = route('tenant.reviews.store', $listing->slug);

        $this->actingAs($visit->tenant)->get(route('listings.show', $listing->slug))->assertOk()->assertSee('Save review');
        $this->post($url, ['review_rating' => 3])->assertRedirect(route('listings.show', $listing->slug));
        $this->post($url, ['review_rating' => 4, 'review_comment' => 'Quiet and clean'])->assertSessionHasNoErrors();
        $this->assertSame(4, Review::query()->sole()->rating);
        $this->get(route('listings.show', $listing->slug))->assertSee('Quiet and clean');

        $this->delete(route('tenant.reviews.destroy', $listing->slug))->assertRedirect();
        $this->assertDatabaseCount('reviews', 0);
    }

    #[TestWith(['pending', '-1 hour'])]
    #[TestWith(['declined', '-1 hour'])]
    #[TestWith(['confirmed', '+1 hour'])]
    public function test_tenant_cannot_review_without_a_completed_confirmed_visit(string $status, string $visitTime): void
    {
        $visit = VisitRequest::factory()->create(['status' => $status, 'requested_at' => now()->modify($visitTime)]);

        $this->actingAs($visit->tenant)->get(route('listings.show', $visit->listing->slug))->assertDontSee('Save review');
        $this->post(route('tenant.reviews.store', $visit->listing->slug), ['review_rating' => 5])->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    #[TestWith([0])]
    #[TestWith([6])]
    #[TestWith([null])]
    public function test_rating_must_be_from_one_to_five(?int $rating): void
    {
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => now()->subHour()]);

        $this->actingAs($visit->tenant)
            ->post(route('tenant.reviews.store', $visit->listing->slug), ['review_rating' => $rating])
            ->assertSessionHasErrors('review_rating');
    }

    public function test_landlord_cannot_change_a_confirmed_visit_after_it_took_place(): void
    {
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => now()->subHour()]);

        $this->actingAs($visit->listing->landlord)
            ->patch(route('landlord.visit-requests.update', $visit), ['status' => 'declined'])
            ->assertSessionHasErrors('visit');

        $this->assertSame('confirmed', $visit->refresh()->status);
    }

    public function test_review_shows_only_the_first_name_and_admin_can_delete_it(): void
    {
        $review = Review::factory()->create([
            'user_id' => User::factory()->create(['name' => 'Maria Santos-Reyes']),
            'comment' => 'Friendly owner',
        ]);
        $url = route('listings.show', $review->listing->slug);

        $this->get($url)->assertSee('Maria')->assertDontSee('Santos-Reyes')->assertDontSee('Delete review');
        $this->actingAs($review->listing->landlord)->delete(route('admin.reviews.destroy', $review))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertSee('Delete review');
        $this->delete(route('admin.reviews.destroy', $review))->assertRedirect();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_removing_a_review_never_removes_another_tenants_review(): void
    {
        $listing = Listing::factory()->create();
        Review::factory()->for($listing)->create();

        $this->actingAs(User::factory()->create())->delete(route('tenant.reviews.destroy', $listing->slug));

        $this->assertDatabaseCount('reviews', 1);
    }
}
