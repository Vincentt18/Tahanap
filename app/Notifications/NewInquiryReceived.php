<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewInquiryReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Inquiry $inquiry)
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
        $listing = $this->inquiry->listing;
        $room = $this->inquiry->room;

        return (new MailMessage)
            ->subject("New inquiry for {$listing->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->inquiry->tenant->name} sent an inquiry about {$listing->title}.")
            ->lineIf($room !== null, "Room: {$room?->name}")
            ->action('Read the inquiry', route('landlord.inquiries.index'))
            ->line('Sign in to read the message and see the tenant’s contact details.');
    }
}
