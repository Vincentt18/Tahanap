<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitRequestCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public VisitRequest $visitRequest)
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
        $details = [
            'title' => $this->visitRequest->listing->title,
            'time' => $this->visitRequest->requested_at->format('M j, Y g:i A'),
        ];

        return (new MailMessage)
            ->subject(__('Visit cancelled: :title', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The visit to :title on :time was cancelled. Please do not go at that time.', $details))
            ->action(__('Open your account'), route('dashboard'));
    }
}
