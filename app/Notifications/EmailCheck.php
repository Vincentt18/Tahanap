<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent right away instead of queued, so the admin sees at once if it failed.
 */
class EmailCheck extends Notification
{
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
            ->subject(__('Tahanap can send emails'))
            ->greeting(__('Hello, :name', ['name' => $notifiable->name]))
            ->line(__('This is the test email you asked for. Emails from Tahanap are working.'));
    }
}
