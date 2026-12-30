<?php

namespace Tests\Feature;

use App\Models\PlaceSuggestion;
use App\Models\ReferencePoint;
use App\Models\User;
use App\Notifications\PlaceSuggestionReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlaceSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private const array SUGGESTION = ['place_name' => 'Marikina Night College', 'place_type' => 'college', 'place_address' => 'Shoe Avenue, Marikina'];

    public function test_verified_user_can_suggest_a_place_that_stays_hidden_until_added(): void
    {
        $this->get(route('listings.search'))->assertSee(route('place-suggestions.create'));
        $this->get(route('place-suggestions.create'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())->get(route('place-suggestions.create'))->assertRedirect(route('verification.notice'));

        $this->actingAs(User::factory()->create())->get(route('place-suggestions.create'))->assertOk();
        $this->post(route('place-suggestions.store'), self::SUGGESTION)->assertRedirect(route('listings.search'));

        $this->assertSame('open', PlaceSuggestion::query()->sole()->status);
        $this->get(route('listings.search'))->assertDontSee('Marikina Night College');
    }

    public function test_known_repeated_and_too_many_suggestions_are_rejected(): void
    {
        $user = User::factory()->create();
        ReferencePoint::factory()->create(['name' => 'Known College']);
        PlaceSuggestion::factory()->create(['name' => 'Waiting College']);
        $this->actingAs($user);
        $url = route('place-suggestions.store');

        $this->post($url, [])->assertSessionHasErrors(['place_name', 'place_type', 'place_address']);
        $this->post($url, [...self::SUGGESTION, 'place_name' => 'known college'])->assertSessionHasErrors('place_name');
        $this->post($url, [...self::SUGGESTION, 'place_name' => 'WAITING college'])->assertSessionHasErrors('place_name');
        PlaceSuggestion::factory()->count(PlaceSuggestion::MAX_OPEN_PER_USER)->for($user, 'suggestedBy')->create();
        $this->post($url, self::SUGGESTION)->assertSessionHasErrors('place_name');

        $this->assertDatabaseMissing('place_suggestions', ['name' => 'Marikina Night College']);
    }

    public function test_admin_adds_a_suggested_place_and_the_person_is_told(): void
    {
        Notification::fake();
        $suggestion = PlaceSuggestion::factory()->create(['name' => 'Marikina Night College']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.reference-points.index'))->assertSee('Marikina Night College');
        $this->get(route('admin.reference-points.create', ['suggestion' => $suggestion->id]))
            ->assertSee('value="Marikina Night College"', false)
            ->assertSee('value="marikina-night-college"', false);
        $this->post(route('admin.reference-points.store'), [
            'name' => 'Marikina Night College', 'slug' => 'marikina-night-college', 'type' => 'college', 'latitude' => 14.65, 'longitude' => 121.1,
            'is_active' => '1', 'suggestion_id' => $suggestion->id,
        ])->assertSessionHasNoErrors();

        $point = ReferencePoint::query()->sole();
        $this->assertSame('approved', $suggestion->fresh()->status);
        $this->assertTrue($point->is_active);
        Notification::assertSentTo(
            $suggestion->suggestedBy,
            fn (PlaceSuggestionReviewed $notification): bool => $notification->toArray($suggestion->suggestedBy)['url'] === route('listings.search', ['reference_point_id' => $point->id, 'sort' => 'distance'], absolute: false),
        );
    }

    public function test_adding_a_place_without_a_suggestion_still_works(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.reference-points.store'), [
            'name' => 'Plain College', 'slug' => 'plain-college', 'type' => 'college', 'latitude' => 14.65, 'longitude' => 121.1, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reference_points', ['slug' => 'plain-college']);
    }

    public function test_admin_can_dismiss_a_suggestion_once(): void
    {
        $suggestion = PlaceSuggestion::factory()->create();
        $url = route('admin.place-suggestions.dismiss', $suggestion);

        $this->actingAs($suggestion->suggestedBy)->patch($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch($url)->assertRedirect(route('admin.reference-points.index'));
        $this->patch($url)->assertConflict();

        $this->assertSame('dismissed', $suggestion->fresh()->status);
        $this->assertStringContainsString('We could not add', $suggestion->suggestedBy->notifications()->sole()->data['text']);
    }
}
