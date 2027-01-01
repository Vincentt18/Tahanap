<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\User;
use App\Services\HelpAssistant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HelpAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_button_is_on_public_account_and_sign_in_pages_but_not_for_admins(): void
    {
        foreach (['home', 'listings.search', 'login', 'contact'] as $routeName) {
            $this->get(route($routeName))->assertOk()->assertSee('data-help-assistant', false);
        }
        $this->actingAs(User::factory()->create(['role' => 'tenant']))
            ->get(route('tenant.dashboard'))->assertSee('data-help-assistant', false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('home'))->assertOk()->assertDontSee('data-help-assistant', false);
    }

    public function test_finder_offers_only_active_places_and_every_choice_is_a_valid_search(): void
    {
        $school = ReferencePoint::factory()->create(['name' => 'Mabini College', 'is_active' => true]);
        ReferencePoint::factory()->create(['name' => 'Closed College', 'is_active' => false]);

        $steps = $this->getJson(route('help-assistant'))->assertOk()->assertDontSee('Closed College')->json('steps');

        $this->assertCount(4, $steps);
        $this->assertSame(['label' => 'Mabini College', 'query' => ['reference_point_id' => $school->id, 'sort' => 'distance']], $steps[0]['options'][0]);
        foreach ($steps as $step) {
            foreach ($step['options'] as $option) {
                $this->get(route('listings.search', $option['query']))->assertOk()->assertSessionHasNoErrors();
            }
        }
    }

    public function test_finder_skips_the_place_question_when_there_are_no_places(): void
    {
        $steps = app(HelpAssistant::class)->for(null)['steps'];

        $this->assertCount(3, $steps);
        $this->assertTrue($steps[0]['acceptsAmount']);
    }

    public function test_combined_choices_find_only_matching_rooms(): void
    {
        $match = Listing::factory()->create(['title' => 'Matching house', 'status' => 'approved']);
        Room::factory()->for($match)->create(['room_type' => 'private', 'monthly_rent' => 2900, 'curfew' => null]);
        $tooExpensive = Listing::factory()->create(['title' => 'Expensive house', 'status' => 'approved']);
        Room::factory()->for($tooExpensive)->create(['room_type' => 'private', 'monthly_rent' => 3100, 'curfew' => null]);
        [$budget, $type, $mustHaves] = app(HelpAssistant::class)->for(null)['steps'];
        $noCurfew = collect($mustHaves['options'])->firstWhere('label', 'No curfew');

        $this->get(route('listings.search', [...$budget['options'][0]['query'], ...$type['options'][0]['query'], ...$noCurfew['query']]))
            ->assertSee('Matching house')
            ->assertDontSee('Expensive house');
    }

    #[TestWith([null])]
    #[TestWith(['tenant'])]
    #[TestWith(['landlord'])]
    public function test_every_answer_has_words_to_find_it_and_a_link_that_opens(?string $role): void
    {
        $user = $role === null ? null : User::factory()->create(['role' => $role]);
        if ($user !== null) {
            $this->actingAs($user);
        }

        $help = $this->getJson(route('help-assistant'))->assertOk()->json();

        $this->assertCount(16, $help['questions']);
        foreach ($help['questions'] as $question) {
            $this->assertNotEmpty($question['keywords'], $question['label']);
            if ($question['link'] !== null) {
                $status = $this->get($question['link']['url'])->getStatusCode();
                $this->assertContains($status, $role === null ? [200, 302] : [200], $question['label'].' '.$question['link']['url']);
            }
        }
        $listed = collect($help['questions'])->where('isListed', true)->pluck('label');
        $this->assertSame($role !== 'landlord', $listed->contains('How do I visit a room?'));
        $this->assertSame($role === 'landlord', $listed->contains('Why is my listing not public yet?'));
        $this->assertSame($role !== 'tenant', $listed->contains('How do I post a listing?'));
        $this->assertSame($role === 'landlord', $help['steps'] === []);
    }

    public function test_unverified_person_is_sent_to_the_page_that_resends_the_email(): void
    {
        $this->actingAs(User::factory()->unverified()->create(['role' => 'tenant']));

        $question = collect($this->getJson(route('help-assistant'))->json('questions'))->firstWhere('label', 'I didn’t get the verification email');

        $this->assertSame(route('verification.notice'), $question['link']['url']);
    }

    public function test_helper_speaks_filipino(): void
    {
        $this->withSession(['locale' => 'fil'])->getJson(route('help-assistant'))
            ->assertJsonPath('text.find', 'Hanapan ako ng kuwarto')
            ->assertJsonPath('steps.0.options.0.label', 'Hanggang ₱3,000');
    }

    public function test_opening_the_helper_does_not_change_where_a_form_returns_to(): void
    {
        $this->get(route('home'));
        $this->getJson(route('help-assistant'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $this->post(route('language.update'), ['locale' => 'fil'])->assertRedirect(route('home'));
    }
}
