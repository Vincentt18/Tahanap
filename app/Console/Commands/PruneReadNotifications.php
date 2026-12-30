<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

#[Signature('notifications:prune')]
#[Description('Delete bell notifications that were read a long time ago')]
class PruneReadNotifications extends Command
{
    private const int KEEP_DAYS = 90;

    public function handle(): int
    {
        $deletedCount = DatabaseNotification::query()
            ->where('read_at', '<', now()->subDays(self::KEEP_DAYS))
            ->delete();

        $this->info("Deleted {$deletedCount} old notifications.");

        return self::SUCCESS;
    }
}
