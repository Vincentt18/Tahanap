<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitReminder;
use App\Notifications\VisitRequestCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VisitReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_people_are_reminded_once_for_each_visit_time(): void
    {
        Notification::fake();
        $this->travelTo('2027-01-05 09:00:00');
        $visit = VisitRequest::factory()->create(['status' => 'confirmed', 'requested_at' => '2027-01-06 09:00:00']);

        $this->artisan('visits:remind')->assertSuccessful();
        $this->artisan('visits:remind')->assertSuccessful();
        Notification::assertSentTimes(VisitReminder::class, 2);
        Notification::assertSentTo([$visit->tenant, $visit->listing->landlord], VisitReminder::class);

        $visit->update(['requested_at' => '2027-01-06 08:00:00']);
        $this->artisan('visits:remind')->assertSuccessful();
        Notification::assertSentTimes(VisitReminder::class, 4);
    }

    #[TestWith(['confirmed', '2027-01-06 09:01:00'])]
    #[TestWith(['confirmed', '2027-01-05 08:59:00'])]
    #[TestWith(['pending', '2027-01-05 15:00:00'])]
    #[TestWith(['declined', '2027-01-05 15:00:00'])]
    #[TestWith(['cancelled', '2027-01-05 15:00:00'])]
    public function test_other_visits_get_no_reminder(string $status, string $time): void
    {
        Notification::fake();
        $this->travelTo('2027-01-05 09:00:00');
        VisitRequest::factory()->create(['status' => $status, 'requested_at' => $time]);

        $this->artisan('visits:remind')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_only_the_tenant_reminder_shows_the_address(): void
    {
        $visit = VisitRequest::factory()->for(Listing::factory()->state(['address' => '12 Mabini Street']))->create(['status' => 'confirmed']);
        $reminder = new VisitReminder($visit);

        $this->assertContains('Address: 12 Mabini Street', $reminder->toMail($visit->tenant)->introLines);
        $this->assertStringContainsString($visit->tenant->name, $reminder->toMail($visit->listing->landlord)->introLines[0]);
        $this->assertFalse((new VisitReminder($visit->fresh()->fill(['status' => 'cancelled'])))->shouldSend($visit->tenant, 'mail'));
    }

    public function test_deleting_a_listing_tells_tenants_with_upcoming_visits(): void
    {
        Notification::fake();
        $listing = Listing::factory()->create();
        $visits = VisitRequest::factory()->for($listing)->count(2)->sequence(['status' => 'pending'], ['status' => 'confirmed'])->create();
        $past = VisitRequest::factory()->for($listing)->attended()->create();
        $declined = VisitRequest::factory()->for($listing)->create(['status' => 'declined']);

        $this->actingAs($listing->landlord)->delete(route('landlord.listings.destroy', $listing))->assertSessionHasNoErrors();

        $this->assertModelMissing($listing);
        Notification::assertSentTo($visits->pluck('tenant'), VisitRequestCancelled::class);
        Notification::assertNotSentTo([$past->tenant, $declined->tenant], VisitRequestCancelled::class);
    }

    #[TestWith(['tenant'])]
    #[TestWith(['landlord'])]
    public function test_deleting_an_account_tells_the_other_person(string $role): void
    {
        Notification::fake();
        $visit = VisitRequest::factory()->create(['status' => 'confirmed']);
        [$leaving, $staying] = $role === 'tenant'
            ? [$visit->tenant, $visit->listing->landlord]
            : [$visit->listing->landlord, $visit->tenant];

        $this->actingAs($leaving)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertModelMissing($leaving);
        Notification::assertSentTo($staying, VisitRequestCancelled::class);
        Notification::assertCount(1);
    }

    public function test_cancelled_notice_still_arrives_from_the_queue_after_the_visit_is_gone(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array']);
        $visit = VisitRequest::factory()->for(Listing::factory()->state(['title' => 'Mabini House']))->create(['status' => 'confirmed']);

        $this->actingAs($visit->listing->landlord)->delete(route('landlord.listings.destroy', $visit->listing));
        $this->assertSame(1, DB::table('jobs')->count());
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true])->assertSuccessful();

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Mabini House', $messages[0]->getOriginalMessage()->getSubject());
        $this->assertSame('Mabini House', User::query()->find($visit->user_id)->notifications()->sole()->data['replacements']['title']);
    }
}
