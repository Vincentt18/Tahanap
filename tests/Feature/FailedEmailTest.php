<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\NewVisitRequestReceived;
use App\Notifications\VerifyEmailAddress;
use App\Notifications\VisitRequestAnswered;
use App\Notifications\VisitRequestCancelled;
use App\Notifications\VisitRequestRescheduled;
use App\Services\EmailHealth;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class FailedEmailTest extends TestCase
{
    use RefreshDatabase;

    private string $workingMailer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workingMailer = config('mail.default');
        config(['queue.default' => 'database']);
    }

    public function test_admin_sends_recent_failed_emails_again(): void
    {
        $waiting = User::factory()->unverified()->create();
        $confirmed = User::factory()->unverified()->create();
        $old = User::factory()->unverified()->create();
        $this->travel(-4)->days();
        $this->failToSend(fn () => $old->sendEmailVerificationNotification());
        $this->travelBack();
        $this->failToSend(function () use ($waiting, $confirmed): void {
            $waiting->sendEmailVerificationNotification();
            $confirmed->sendEmailVerificationNotification();
        });
        $confirmed->markEmailAsVerified();
        $this->assertDatabaseCount('failed_jobs', 3);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.dashboard'))->assertSee('2 recent emails were not sent.')->assertDontSee('Send again');
        app(EmailHealth::class)->noteSuccess();
        $this->get(route('admin.dashboard'))->assertSee('2 emails from the last 3 days were not sent.');
        $this->followingRedirects()->from(route('admin.dashboard'))->post(route('admin.failed-emails.resend'))
            ->assertSee('The emails are being sent again.')
            ->assertDontSee('from the last 3 days');
        $this->work();

        $this->assertSame([$waiting->email], $this->recipients()->all());
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertDatabaseEmpty('jobs');
        $this->followingRedirects()->from(route('admin.dashboard'))->post(route('admin.failed-emails.resend'))
            ->assertSee('There are no emails to send again.');
    }

    public function test_an_email_that_fails_again_stays_on_the_list(): void
    {
        $this->failToSend(fn () => User::factory()->unverified()->create()->sendEmailVerificationNotification());
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->failToSend(fn () => $this->post(route('admin.failed-emails.resend')));

        $this->assertDatabaseCount('failed_jobs', 1);
        $this->get(route('admin.dashboard'))->assertSee('Emails are not being sent')->assertSee('1 recent email was not sent.');
    }

    public function test_outdated_visit_emails_are_skipped(): void
    {
        $tenant = User::factory()->create();
        $visit = VisitRequest::factory()->for($tenant, 'tenant')->create(['status' => 'pending', 'requested_at' => now()->addDays(2)]);
        $emails = fn (): array => [
            'new' => (new NewVisitRequestReceived($visit))->shouldSend($tenant, 'mail'),
            'moved' => (new VisitRequestRescheduled($visit, 'Jan 1, 2027 9:00 AM'))->shouldSend($tenant, 'mail'),
            'confirmed' => (new VisitRequestAnswered($visit, 'confirmed'))->shouldSend($tenant, 'mail'),
            'cancelled' => (new VisitRequestCancelled($visit))->shouldSend($tenant, 'mail'),
        ];

        $this->assertSame(['new' => true, 'moved' => true, 'confirmed' => false, 'cancelled' => true], $emails());
        $visit->update(['status' => 'confirmed']);
        $this->assertSame(['new' => false, 'moved' => false, 'confirmed' => true, 'cancelled' => true], $emails());
        $this->travel(3)->days();
        $this->assertSame(['new' => false, 'moved' => false, 'confirmed' => false, 'cancelled' => false], $emails());
        $this->assertTrue((new NewVisitRequestReceived($visit))->shouldSend($tenant, 'database'), 'The bell keeps its own history.');
        $this->assertFalse((new VerifyEmailAddress)->shouldSend($tenant, 'mail'));
    }

    public function test_failed_emails_are_deleted_after_a_week(): void
    {
        foreach (['old' => 8, 'recent' => 6] as $uuid => $days) {
            DB::table('failed_jobs')->insert([
                'uuid' => $uuid, 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subDays($days),
            ]);
        }
        $command = collect(app(Schedule::class)->events())
            ->map(fn (Event $event): string => Str::after((string) $event->command, Artisan::artisanBinary().' '))
            ->sole(fn (string $command): bool => str_starts_with($command, 'queue:prune-failed'));

        $this->artisan($command)->assertSuccessful();

        $this->assertSame(['recent'], DB::table('failed_jobs')->pluck('uuid')->all());
    }

    public function test_only_admins_can_send_failed_emails_again(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->post(route('admin.failed-emails.resend'))
            ->assertForbidden();
    }

    /**
     * Port 1 on this computer refuses connections, like a mail server that is down.
     */
    private function failToSend(callable $send): void
    {
        config([
            'mail.mailers.down' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 3],
            'mail.default' => 'down',
        ]);
        $send();
        $this->work(tries: 1);
        config(['mail.default' => $this->workingMailer]);
    }

    private function work(int $tries = 3): void
    {
        DB::table('jobs')->get()->each(function (object $job) use ($tries): void {
            $payload = json_decode($job->payload, true);
            DB::table('jobs')->where('id', $job->id)->update(['payload' => json_encode([...$payload, 'maxTries' => $tries])]);
        });
        $this->artisan('queue:work', ['--stop-when-empty' => true]);
    }

    /**
     * @return Collection<int, string>
     */
    private function recipients(): Collection
    {
        return collect(Mail::mailer($this->workingMailer)->getSymfonyTransport()->messages())
            ->map(fn ($message): string => $message->getEnvelope()->getRecipients()[0]->getAddress())
            ->values();
    }
}
