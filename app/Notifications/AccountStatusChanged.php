<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public bool $isSuspended, public ?string $reason = null)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        if ($this->isSuspended) {
            return $mail
                ->subject(__('Your Tahanap account is suspended'))
                ->line(__('You cannot sign in, and your listings are hidden. Upcoming visits were cancelled.'))
                ->line(__('Reason: :reason', ['reason' => $this->reason]))
                ->line(__('If you think this is a mistake, contact us.'))
                ->action(__('Contact us'), route('contact'));
        }

        return $mail
            ->subject(__('Your Tahanap account is active again'))
            ->line(__('You can sign in and use your account again.'))
            ->action(__('Log in'), route('login'));
    }
}
