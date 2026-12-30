<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewVisitRequestReceived extends Notification implements ShouldQueue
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
        $listing = $this->visitRequest->listing;
        $room = $this->visitRequest->room;

        return (new MailMessage)
            ->subject("New visit request for {$listing->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->visitRequest->tenant->name} would like to visit {$listing->title}.")
            ->line('Preferred time: '.$this->visitRequest->requested_at->format('M j, Y g:i A'))
            ->lineIf($room !== null, "Room: {$room?->name}")
            ->action('Respond to the request', route('landlord.inquiries.index'))
            ->line('Sign in to confirm or decline the visit.');
    }
}
