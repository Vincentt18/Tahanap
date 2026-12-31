<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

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

    public bool $isRemovedByAdmin = false;

    /**
     * Keep the details as text, so the notice is still sent after the visit is deleted.
     */
    public function __construct(VisitRequest $visitRequest, bool $isRemovedByAdmin = false)
    {
        $this->title = $visitRequest->listing->title;
        $this->time = $visitRequest->requested_at->format('M j, Y g:i A');
        $this->isRemovedByAdmin = $isRemovedByAdmin;
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Skip an email that waited until the time of the visit was over.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel !== 'mail' || Carbon::parse($this->time)->isFuture();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $details = ['title' => $this->title, 'time' => $this->time];

        return (new MailMessage)
            ->subject(__('Visit cancelled: :title', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The visit to :title on :time was cancelled. Please do not go at that time.', $details))
            ->lineIf($this->isRemovedByAdmin, __('An admin removed this listing after a report. Do not send any payment for it.'))
            ->action(__('Open your account'), route('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('calendar', $this->isRemovedByAdmin ? 'Visit cancelled, listing removed by an admin: :title' : 'Visit cancelled: :title', ['title' => $this->title], 'dashboard');
    }
}
