<?php

namespace App\Services;

use Cron\CronExpression;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends queued emails and runs overdue scheduled commands after a visitor's page was sent, for hosts without
 * cron jobs and queue workers. Turned on with RUN_TASKS_ON_VISITS.
 */
class VisitTaskRunner
{
    private const int SECONDS_BETWEEN_CHECKS = 60;

    private const int LOCK_SECONDS = 180;

    /**
     * Backups need mysqldump and more time than a page visit allows.
     *
     * @var list<string>
     */
    private const array SKIPPED_COMMANDS = ['app:backup'];

    private bool $hasNewJobs = false;

    public function __construct(private Application $app, private Kernel $artisan) {}

    /**
     * A page that queued an email should send it right away instead of waiting for a later visit.
     */
    public function noteNewJob(): void
    {
        $this->hasNewJobs = true;
    }

    /**
     * This must never throw, because the visitor already has their page.
     */
    public function run(): void
    {
        try {
            $isTimeToCheck = Cache::add('visit-tasks:checked', true, self::SECONDS_BETWEEN_CHECKS);

            if ($isTimeToCheck || $this->hasNewJobs) {
                Cache::lock('visit-tasks:running', self::LOCK_SECONDS)->get(fn () => $this->runTasks($isTimeToCheck));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function runTasks(bool $isTimeToCheck): void
    {
        ignore_user_abort(true);
        $this->hasNewJobs = false;

        // Emails must not take the language or the address of the visitor who happened to load a page.
        $this->app->setLocale(config('app.fallback_locale'));
        URL::useOrigin(config('app.url'));
        URL::forceScheme((string) parse_url((string) config('app.url'), PHP_URL_SCHEME));

        $this->artisan->bootstrap();

        if ($isTimeToCheck) {
            $this->runOverdueCommand();
        }

        $this->artisan->call('queue:work', ['--stop-when-empty' => true, '--max-time' => 20, '--tries' => 3, '--backoff' => 60]);
    }

    /**
     * Only one command runs per visit, so no single page visit takes long.
     */
    private function runOverdueCommand(): void
    {
        foreach ($this->app->make(Schedule::class)->events() as $event) {
            $command = Str::after((string) $event->command, Artisan::artisanBinary().' ');

            if (in_array($command, self::SKIPPED_COMMANDS, true) || ! $this->isOverdue($event, $command)) {
                continue;
            }

            Cache::forever($this->lastRunKey($command), now()->getTimestamp());
            $this->artisan->call($command);

            return;
        }
    }

    private function isOverdue(Event $event, string $command): bool
    {
        $lastRun = Cache::get($this->lastRunKey($command));
        $lastDue = (new CronExpression($event->expression))
            ->getPreviousRunDate(now()->toDateTimeString(), allowCurrentDate: true, timeZone: now()->tzName)
            ->getTimestamp();

        return ($lastRun === null || (int) $lastRun < $lastDue) && $event->filtersPass($this->app);
    }

    private function lastRunKey(string $command): string
    {
        return 'visit-tasks:last-run:'.hash('xxh128', $command);
    }
}
