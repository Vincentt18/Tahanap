<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_can_add_edit_and_remove_a_public_reply(): void
    {
        $review = Review::factory()->for(User::factory()->state(['role' => 'tenant']), 'author')->create(['updated_at' => now()->subMonth()]);
        $reviewedAt = $review->updated_at->toDateTimeString();
        $page = route('listings.show', $review->listing->slug);
        $url = route('reviews.reply.update', $review);

        $this->actingAs($review->listing->landlord)->get($page)->assertSee('Reply to this review');
        $this->from($page)->put($url, ['landlord_reply' => 'Thank you for visiting'])->assertRedirect($page.'#reviews');
        $this->put($url, ['landlord_reply' => 'Thank you, come back soon'])->assertSessionHasNoErrors();
        $this->assertSame($reviewedAt, $review->refresh()->updated_at->toDateTimeString());
        $this->assertSame(1, $review->author->notifications()->count());

        $this->post(route('logout'));
        $this->get($page)->assertSee('Thank you, come back soon')->assertDontSee('Edit your reply')->assertDontSee('Remove reply');

        $this->actingAs($review->listing->landlord)->delete(route('reviews.reply.destroy', $review))->assertRedirect();
        $this->assertNull($review->refresh()->landlord_reply);
    }

    public function test_only_the_listing_landlord_can_reply(): void
    {
        $review = Review::factory()->create();

        foreach (['landlord', 'tenant', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->put(route('reviews.reply.update', $review), ['landlord_reply' => 'Not mine'])
                ->assertForbidden();
        }
        $this->assertNull($review->refresh()->landlord_reply);
    }

    public function test_admin_can_remove_a_reply_but_other_people_cannot(): void
    {
        $review = Review::factory()->create(['landlord_reply' => 'Rude reply', 'landlord_replied_at' => now()]);

        $this->actingAs(User::factory()->create(['role' => 'landlord']))->delete(route('reviews.reply.destroy', $review))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('reviews.reply.destroy', $review))->assertRedirect();

        $this->assertNull($review->refresh()->landlord_reply);
    }

    public function test_an_empty_reply_shows_the_error_on_the_right_review(): void
    {
        $review = Review::factory()->create();
        $page = route('listings.show', $review->listing->slug);

        $this->actingAs($review->listing->landlord)->from($page)
            ->put(route('reviews.reply.update', $review), ['landlord_reply' => ''])
            ->assertSessionHasErrorsIn('reviewReply'.$review->id, 'landlord_reply');
    }

    public function test_landlord_is_told_about_a_new_review_once(): void
    {
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => now()->subHour()]);
        $url = route('tenant.reviews.store', $visit->listing->slug);

        $this->actingAs($visit->tenant)->post($url, ['review_rating' => 3])->assertSessionHasNoErrors();
        $this->post($url, ['review_rating' => 4])->assertSessionHasNoErrors();

        $notification = $visit->listing->landlord->notifications()->sole();
        $this->assertSame('New review for :title', $notification->data['text']);
        $this->actingAs($visit->listing->landlord)->get(route('notifications.show', $notification->id))
            ->assertRedirect(route('listings.show', $visit->listing->slug).'#reviews');
    }
}
