<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewVisitRequestReceived extends Notification implements ShouldQueue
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

    /**
     * Skip an email that waited until the visit was answered, cancelled, or over.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel !== 'mail'
            || (($this->visitRequest->status ?? 'pending') === 'pending' && $this->visitRequest->requested_at->isFuture());
    }

    public function toMail(object $notifiable): MailMessage
    {
        $listing = $this->visitRequest->listing;
        $room = $this->visitRequest->room;

        return (new MailMessage)
            ->subject(__('New visit request for :title', ['title' => $listing->title]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__(':name would like to visit :title.', ['name' => $this->visitRequest->tenant->name, 'title' => $listing->title]))
            ->line(__('Preferred time: :time', ['time' => $this->visitRequest->requested_at->format('M j, Y g:i A')]))
            ->lineIf($room !== null, __('Room: :name', ['name' => $room?->name]))
            ->action(__('Respond to the request'), route('landlord.inquiries.index'))
            ->line(__('Sign in to confirm or decline the visit.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('calendar', 'New visit request for :title', ['title' => $this->visitRequest->listing->title], 'landlord.inquiries.index');
    }
}
