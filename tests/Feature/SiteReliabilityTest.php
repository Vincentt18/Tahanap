<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ErrorOccurred;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class SiteReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_and_errors_have_security_headers(): void
    {
        Vite::useHotFile(storage_path('framework/testing/no-hot-file'));

        foreach (['/', '/missing-page'] as $path) {
            $response = $this->get($path)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('Strict-Transport-Security');
            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("object-src 'none'", $policy);
            $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $policy);
        }
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_views_have_no_inline_event_handlers_that_the_policy_would_block(): void
    {
        $views = collect(app('files')->allFiles(resource_path('views')))
            ->filter(fn ($file): bool => preg_match('/\son(click|submit|change|load)=/', $file->getContents()) === 1)
            ->map->getRelativePathname()
            ->values()
            ->all();

        $this->assertSame([], $views);
    }

    #[TestWith([403, 'You cannot open this page'])]
    #[TestWith([404, 'Page not found'])]
    #[TestWith([409, 'Only pending listings can be approved.'])]
    #[TestWith([419, 'This page expired'])]
    #[TestWith([429, 'Too many tries'])]
    #[TestWith([500, 'Something went wrong'])]
    #[TestWith([503, 'We will be right back'])]
    public function test_error_pages_are_friendly(int $status, string $text): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/test-error', fn () => abort($status, $status === 409 ? 'Only pending listings can be approved.' : ''));

        $this->get('/test-error')->assertStatus($status)->assertSee($text)->assertSee('Go to the home page');
    }

    public function test_missing_pages_use_the_chosen_language(): void
    {
        $this->withSession(['locale' => 'fil'])->get('/missing-page')->assertNotFound()->assertSee('Hindi nakita ang page');
    }

    public function test_unexpected_errors_are_emailed_once_without_private_values(): void
    {
        Notification::fake();
        config(['app.debug' => false, 'app.error_alert_email' => 'owner@example.com']);
        Route::get('/test-crash', fn () => throw new RuntimeException('Payment service is down'));
        Route::get('/test-query', fn () => DB::select('select * from missing_table where email = ?', ['secret@example.com']));

        $this->get('/test-crash?token=private')->assertServerError()->assertDontSee('Payment service is down');
        $this->get('/test-crash')->assertServerError();
        $this->get('/test-query')->assertServerError();
        $this->get('/missing-page')->assertNotFound();

        $alerts = Notification::sent(new AnonymousNotifiable, ErrorOccurred::class);
        $this->assertCount(2, $alerts);
        $this->assertSame(['Payment service is down', 'GET /test-crash'], [$alerts[0]->description, $alerts[0]->source]);
        $this->assertStringNotContainsString('secret@example.com', $alerts[1]->description);
        $this->assertStringContainsString('Payment service is down', (string) $alerts[0]->toMail(new AnonymousNotifiable)->render());
    }

    public function test_a_failing_alert_never_hides_the_original_error(): void
    {
        config(['app.debug' => false, 'app.error_alert_email' => 'owner@example.com', 'mail.default' => 'missing-mailer']);
        Route::get('/test-crash', fn () => throw new RuntimeException('Down'));

        $this->get('/test-crash')->assertServerError()->assertSee('Something went wrong');
    }

    public function test_daily_jobs_are_scheduled(): void
    {
        $times = collect(app(Schedule::class)->events())->mapWithKeys(fn ($event): array => [
            str($event->command)->afterLast(' ')->toString() => $event->expression,
        ]);

        $this->assertSame('0 2 * * *', $times['app:backup']);
        $this->assertSame('0 7 * * *', $times['listings:check-availability']);
    }

    public function test_listing_page_has_details_for_search_engines_and_link_previews(): void
    {
        $listing = Listing::factory()->has(Room::factory()->state(['monthly_rent' => 4500]))->create([
            'title' => 'Sunny "Best" House',
            'neighborhood' => 'Katipunan',
        ]);
        $listing->photos()->create(['path' => 'listings/1/cover.webp', 'kind' => 'image', 'is_cover' => true]);
        $url = route('listings.show', $listing->slug);

        $this->get($url.'?reviews_page=1')
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:title" content="Sunny &quot;Best&quot; House · Tahanap">', false)
            ->assertSee('Rooms from ₱4,500 per month in Katipunan.')
            ->assertSee(asset('storage/listings/1/cover.webp'))
            ->assertDontSee('noindex');
        $this->get(route('home'))->assertSee(asset('images/share.png'))->assertDontSee('noindex');
        $this->assertFileExists(public_path('images/share.png'));
        $this->get(route('listings.search', ['max_rent' => 5000]))->assertSee('noindex');
        $this->get(route('login'))->assertSee('noindex');
        $listing->update(['status' => 'pending']);
        $this->actingAs($listing->landlord)->get($url)->assertSee('noindex');
    }

    public function test_sitemap_lists_only_public_listings_and_robots_points_to_it(): void
    {
        $public = Listing::factory()->create();
        $hidden = [
            Listing::factory()->create(['status' => 'pending']),
            Listing::factory()->create(['paused_at' => now()]),
            Listing::factory()->for(User::factory()->create(['role' => 'landlord', 'suspended_at' => now()]), 'landlord')->create(),
        ];

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $urls = array_map(fn ($entry): string => (string) $entry->loc, iterator_to_array($xml->url, false));
        $this->assertContains(route('listings.show', $public->slug), $urls);
        foreach ($hidden as $listing) {
            $this->assertNotContains(route('listings.show', $listing->slug), $urls);
        }
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'))->assertSee('Disallow: /admin/');
    }
}
