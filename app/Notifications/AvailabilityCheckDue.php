<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AvailabilityCheckDue extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    /**
     * @param  list<int>  $listingIds
     */
    public function __construct(public array $listingIds)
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
        $mail = (new MailMessage)
            ->subject(__('Are your listings still available?'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Please confirm that these places still have a room for rent:'));

        foreach (Listing::query()->whereKey($this->listingIds)->orderBy('title')->pluck('title') as $title) {
            $mail->line('• '.$title);
        }

        return $mail
            ->line(__('Listings without an answer in :days days will be hidden from tenants. You can show them again at any time.', ['days' => Listing::AVAILABILITY_ANSWER_DAYS]))
            ->action(__('Confirm availability'), route('landlord.listings.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('clock', 'Are your listings still available?', [], 'landlord.listings.index');
    }
}
