<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class VerifyEmailAddress extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct()
    {
        $this->afterCommit();
    }

    /**
     * Skip an email that waited until the address was already confirmed.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return ! $notifiable->hasVerifiedEmail();
    }
}
