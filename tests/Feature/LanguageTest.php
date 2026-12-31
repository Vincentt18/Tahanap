<?php

namespace Tests\Feature;

use App\Http\Requests\UserSearchRequest;
use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\Room;
use App\Models\User;
use App\Models\VisitingHour;
use App\Notifications\ListingReviewed;
use App\Services\ListingSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_between_english_and_filipino(): void
    {
        $this->get(route('home'))->assertSee('lang="en"', false)->assertSee('Featured stays');
        $this->from(route('home'))->post(route('language.update'), ['locale' => 'fil'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertSee('lang="fil"', false)->assertSee('Mga tampok na tuluyan')->assertDontSee('Featured stays');
        $this->post(route('language.update'), ['locale' => 'en']);
        $this->get(route('home'))->assertSee('Featured stays');
    }

    public function test_unknown_language_is_rejected(): void
    {
        $this->post(route('language.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_language_choice_is_saved_to_the_account_and_used_for_emails(): void
    {
        Notification::fake();
        $landlord = User::factory()->create(['role' => 'landlord']);
        $listing = Listing::factory()->for($landlord, 'landlord')->create();

        $this->actingAs($landlord)->post(route('language.update'), ['locale' => 'fil']);
        $this->flushSession();
        $this->actingAs($landlord->refresh())->get(route('landlord.dashboard'))->assertSee('lang="fil"', false);
        $landlord->notify(new ListingReviewed($listing, 'approved'));

        Notification::assertSentTo(
            $landlord,
            fn (ListingReviewed $notification, array $channels, object $notifiable, ?string $locale): bool => $locale === 'fil',
        );
        app()->setLocale('fil');
        $this->assertStringStartsWith('Nakalathala na', (new ListingReviewed($listing, 'approved'))->toMail($landlord)->subject);
    }

    public function test_language_chosen_as_a_guest_is_kept_after_registration(): void
    {
        $this->post(route('language.update'), ['locale' => 'fil']);
        $this->post(route('register'), [
            'name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'tenant',
            'password' => 'password', 'password_confirmation' => 'password', 'privacy_consent' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('fil', User::query()->sole()->locale);
    }

    public function test_validation_messages_are_in_filipino(): void
    {
        $this->withSession(['locale' => 'fil'])->post(route('login'), ['password' => 'x'])
            ->assertSessionHasErrors(['email' => 'Kailangan ang email address.']);
    }

    public function test_every_visible_phrase_has_a_filipino_translation(): void
    {
        $translations = json_decode(File::get(lang_path('fil.json')), true, flags: JSON_THROW_ON_ERROR);
        $phrases = collect([
            ...array_values(ListingReport::REASONS),
            ...array_values(ConversationReport::REASONS),
            ...array_values(ListingSearch::UTILITIES),
            ...array_values(ListingSearch::AMENITIES),
            ...array_values(ListingSearch::WALKING_TIMES),
            ...array_values(AdminAction::LABELS),
            ...array_values(LandlordVerification::DOCUMENT_TYPES),
            ...array_values(UserSearchRequest::STATUSES),
            ...array_values(VisitingHour::WEEKDAYS),
            ...array_values(Room::VISITOR_RULES),
            'Cancelled', 'Pets', 'Smoking',
        ]);
        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())] as $file) {
            preg_match_all("/(?:__|trans_choice|@lang)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/u", $file->getContents(), $matches);
            preg_match_all("/with\\('status', (?:[^']*\\? )?'((?:[^'\\\\]|\\\\.)*)'(?: : '((?:[^'\\\\]|\\\\.)*)')?/u", $file->getContents(), $statuses);
            $phrases = $phrases->merge($matches[1])->merge($statuses[1])->merge($statuses[2]);
        }

        $missing = $phrases
            ->map(fn (string $phrase): string => stripslashes($phrase))
            ->filter(fn (string $phrase): bool => $phrase !== '' && ! preg_match('/^(auth\.|[a-z]+(-[a-z]+)+$)/', $phrase))
            ->reject(fn (string $phrase): bool => isset($translations[$phrase]))
            ->unique()
            ->values()
            ->all();

        $this->assertGreaterThan(300, $phrases->unique()->count());
        $this->assertSame([], $missing);
    }
}
