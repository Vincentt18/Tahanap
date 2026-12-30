<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingReviewed extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public bool $hasCancelledVisits = false;

    public function __construct(public Listing $listing, public string $status, public ?string $reason = null, bool $hasCancelledVisits = false)
    {
        $this->hasCancelledVisits = $hasCancelledVisits;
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
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        if ($this->status === 'approved') {
            return $mail
                ->subject(__('Your listing is live: :title', $title))
                ->line(__(':title was approved and tenants can now find it.', $title))
                ->action(__('View your listing'), route('listings.show', $this->listing->slug));
        }

        return $mail
            ->subject(__('Your listing needs changes: :title', $title))
            ->line(__(':title is not public right now. Please review the feedback below.', $title))
            ->line(__('Admin feedback: :reason', ['reason' => $this->reason]))
            ->lineIf($this->hasCancelledVisits, __('Upcoming visits to this listing were cancelled, and the tenants were told.'))
            ->action(__('Update your listing'), route('landlord.listings.edit', $this->listing));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->status === 'approved'
            ? $this->bellEntry('check', 'Your listing is live: :title', ['title' => $this->listing->title], 'listings.show', $this->listing->slug)
            : $this->bellEntry('flag', 'Your listing needs changes: :title', ['title' => $this->listing->title], 'landlord.listings.edit', $this->listing->getKey());
    }
}
