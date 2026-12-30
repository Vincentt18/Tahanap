<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RoomsReadyToOpen extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    /**
     * @param  list<string>  $roomNames
     */
    public function __construct(public Listing $listing, public array $roomNames)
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
        $title = ['title' => $this->listing->title];
        $mail = (new MailMessage)
            ->subject(__('Is your room ready? :title', $title))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('The opening date you set has arrived for these rooms at :title:', $title));

        foreach ($this->roomNames as $roomName) {
            $mail->line('• '.$roomName);
        }

        return $mail
            ->line(__('Tenants cannot find them in the usual search until you choose “Available now”. If a room is not ready yet, set a new date.'))
            ->action(__('Update your rooms'), route('landlord.listings.edit', $this->listing));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('door', 'Is your room ready? :title', ['title' => $this->listing->title], 'landlord.listings.edit', $this->listing->getKey());
    }
}
