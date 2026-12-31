<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Emails that gave up after several tries. Each notification decides for itself if it is outdated by now.
 */
class FailedEmails
{
    /**
     * Older messages would confuse people more than they help.
     */
    public const int RESEND_WITHIN_DAYS = 3;

    /**
     * They can hold personal details, so they are deleted soon after they can no longer be sent.
     */
    public const int KEEP_DAYS = 7;

    public function __construct(private VisitTaskRunner $visitTaskRunner) {}

    public function count(): int
    {
        return $this->recent()->count();
    }

    /**
     * Put them back in the queue. An email that fails again returns to the list.
     */
    public function sendAgain(): int
    {
        $ids = $this->recent()->orderBy('id')->pluck('uuid')->all();

        if ($ids !== []) {
            Artisan::call('queue:retry', ['id' => $ids]);
            $this->visitTaskRunner->noteNewJob();
        }

        return count($ids);
    }

    private function recent(): Builder
    {
        return DB::table((string) config('queue.failed.table'))
            ->whereLike('payload', '%Notifications%')
            ->where('failed_at', '>=', now()->subDays(self::RESEND_WITHIN_DAYS));
    }
}
