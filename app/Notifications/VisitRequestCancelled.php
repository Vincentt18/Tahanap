<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitRequestCancelled extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public string $title;

    public string $time;

    /**
     * Keep the details as text, so the notice is still sent after the visit is deleted.
     */
    public function __construct(VisitRequest $visitRequest)
    {
        $this->title = $visitRequest->listing->title;
        $this->time = $visitRequest->requested_at->format('M j, Y g:i A');
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $details = ['title' => $this->title, 'time' => $this->time];

        return (new MailMessage)
            ->subject(__('Visit cancelled: :title', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The visit to :title on :time was cancelled. Please do not go at that time.', $details))
            ->action(__('Open your account'), route('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('calendar', 'Visit cancelled: :title', ['title' => $this->title], 'dashboard');
    }
}
