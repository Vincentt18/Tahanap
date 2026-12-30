<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent right away instead of queued, because the queue itself may be what failed.
 */
class ErrorOccurred extends Notification
{
    public function __construct(
        public string $type,
        public string $description,
        public string $location,
        public string $source,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject('Tahanap error: '.class_basename($this->type))
            ->greeting('Something went wrong on Tahanap')
            ->line($this->description)
            ->line('Where: '.$this->location)
            ->line('Request: '.$this->source)
            ->line('Time: '.now()->format('M j, Y g:i A'))
            ->line('Full details are in storage/logs. The same error is emailed at most once every 15 minutes.');
    }
}
