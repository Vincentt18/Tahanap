<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingsHidden extends Notification implements ShouldQueue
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
            ->subject(__('Some of your listings are now hidden'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('We did not get an answer about these places, so tenants can no longer see them:'));

        foreach (Listing::query()->whereKey($this->listingIds)->orderBy('title')->pluck('title') as $title) {
            $mail->line('• '.$title);
        }

        return $mail
            ->line(__('You can show them again with one click. They do not need another review.'))
            ->action(__('Show my listings again'), route('landlord.listings.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('clock', 'Some of your listings are now hidden', [], 'landlord.listings.index');
    }
}
