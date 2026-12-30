<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitDisagreementSettled extends Notification implements ShouldQueue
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
        $tookPlace = $this->visitRequest->attendance_decision === true;

        return (new MailMessage)
            ->subject(__('An admin checked the visit to :title', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($tookPlace
                ? __('An admin decided that the visit to :title on :time took place. The tenant can review the place.', $details)
                : __('An admin decided that the visit to :title on :time did not take place. The tenant cannot review the place for this visit.', $details))
            ->line(__('If you think this is a mistake, contact us.'))
            ->action(__('Contact us'), route('contact'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('check', 'An admin checked the visit to :title', ['title' => $this->visitRequest->listing->title], 'dashboard');
    }
}
