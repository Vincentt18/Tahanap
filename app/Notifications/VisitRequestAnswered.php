<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitRequestAnswered extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public VisitRequest $visitRequest, public string $status)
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
        $isConfirmed = $this->status === 'confirmed';
        $listing = $this->visitRequest->listing;
        $visitTime = $this->visitRequest->requested_at->format('M j, Y g:i A');

        return (new MailMessage)
            ->subject($isConfirmed
                ? __('Visit confirmed: :title', ['title' => $listing->title])
                : __('Visit declined: :title', ['title' => $listing->title]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($isConfirmed
                ? __('The landlord confirmed your visit to :title on :time.', ['title' => $listing->title, 'time' => $visitTime])
                : __('The landlord declined your visit to :title on :time.', ['title' => $listing->title, 'time' => $visitTime]))
            ->lineIf(! $isConfirmed, __('You can send another request with a different time.'))
            ->action(__('View your requests'), route('tenant.dashboard'));
    }
}
