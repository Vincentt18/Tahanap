<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitMarkedAsMissed extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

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
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $details = [
            'title' => $this->visitRequest->listing->title,
            'time' => $this->visitRequest->requested_at->format('M j, Y g:i A'),
        ];

        return (new MailMessage)
            ->subject(__('Did you visit :title?', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The landlord said you did not come to the visit to :title on :time.', $details))
            ->line(__('If you did go, answer “Yes” in your account. An admin will then check it.'))
            ->action(__('Answer'), route('tenant.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('calendar', 'Did you visit :title?', ['title' => $this->visitRequest->listing->title], 'tenant.dashboard');
    }
}
