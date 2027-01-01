<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use App\Services\VisitTaskRunner;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VisitTaskRunnerTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $commands = [];

    private VisitTaskRunner $taskRunner;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        $this->taskRunner = app(VisitTaskRunner::class);
    }

    public function test_queued_emails_are_sent_in_english_with_links_to_the_real_address(): void
    {
        config(['app.url' => 'https://tahanap.example']);
        app()->setLocale('fil');
        User::factory()->unverified()->create()->notify(new VerifyEmailAddress);
        $this->assertSame(1, DB::table('jobs')->count());

        $this->runTasks();

        $this->assertSame(0, DB::table('jobs')->count());
        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('https://tahanap.example/verify-email/', $message->getTextBody());
        $this->assertSame('Verify your email address', $message->getSubject());
    }

    public function test_only_one_check_a_minute_unless_the_page_queued_something(): void
    {
        $this->recordCommandsOnly();
        $this->runTasks();
        $this->assertContains('queue:work', $this->commands);
        $this->commands = [];

        $this->runTasks();
        $this->assertSame([], $this->commands);

        $this->taskRunner->noteNewJob();
        $this->runTasks();
        $this->assertSame(['queue:work'], $this->commands);
    }

    public function test_overdue_commands_run_once_per_period_even_when_nobody_visited_at_the_exact_time(): void
    {
        $this->travelTo(Carbon::parse('2027-01-05 13:20'));
        $firstDay = $this->scheduledCommandsRunIn(minutes: 12);

        $this->assertEqualsCanonicalizing([
            'listings:check-availability', 'notifications:prune', 'model:prune', 'queue:prune-failed', 'visits:remind', 'rooms:remind-openings', 'saved-searches:alert', 'photos:fingerprint',
        ], array_values(array_diff($firstDay, ['walking-routes:update'])));
        $this->assertNotContains('app:backup', $firstDay);

        $this->travelTo(Carbon::parse('2027-01-05 13:45'));
        $this->assertSame([], array_values(array_diff($this->scheduledCommandsRunIn(minutes: 8), ['walking-routes:update'])));

        $this->travelTo(Carbon::parse('2027-01-06 07:30'));
        $nextMorning = $this->scheduledCommandsRunIn(minutes: 10);
        $this->assertContains('listings:check-availability', $nextMorning);
        $this->assertNotContains('saved-searches:alert', $nextMorning);
    }

    public function test_visit_reminders_wait_for_daytime(): void
    {
        $this->travelTo(Carbon::parse('2027-01-05 02:10'));

        $this->assertNotContains('visits:remind', $this->scheduledCommandsRunIn(minutes: 10));
    }

    public function test_a_failing_task_never_reaches_the_visitor(): void
    {
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => 'not a job', 'attempts' => 0, 'available_at' => 0, 'created_at' => 0]);
        config(['queue.connections.database.table' => 'missing_table']);

        $this->runTasks();

        $this->assertSame(1, DB::table('jobs')->count());
    }

    /**
     * @return list<string>
     */
    private function scheduledCommandsRunIn(int $minutes): array
    {
        $this->recordCommandsOnly();
        for ($minute = 0; $minute < $minutes; $minute++) {
            $this->loadScheduleAsANewPageDoes();
            $this->runTasks();
            $this->travel(61)->seconds();
        }

        return array_values(array_diff($this->commands, ['queue:work']));
    }

    private function loadScheduleAsANewPageDoes(): void
    {
        $this->app->forgetInstance(Schedule::class);
        Facade::clearResolvedInstance(Schedule::class);
        require base_path('routes/console.php');
    }

    private function recordCommandsOnly(): void
    {
        $this->commands = [];
        app(Kernel::class)->bootstrap();
        $kernel = $this->createStub(Kernel::class);
        $kernel->method('call')->willReturnCallback(function (string $command): int {
            $this->commands[] = strtok($command, ' ');

            return 0;
        });
        $this->taskRunner = new VisitTaskRunner($this->app, $kernel);
    }

    private function runTasks(): void
    {
        $this->taskRunner->run();
    }
}
