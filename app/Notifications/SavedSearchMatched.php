<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Models\SavedSearch;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SavedSearchMatched extends Notification implements ShouldQueue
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
    public function __construct(public SavedSearch $savedSearch, public array $listingIds)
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
        $titles = Listing::query()
            ->whereKey($this->listingIds)
            ->published()
            ->orderBy('title')
            ->pluck('title');

        $mail = (new MailMessage)
            ->subject(__('New places for “:name”', ['name' => $this->savedSearch->name]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('These places now match your saved search “:name”:', ['name' => $this->savedSearch->name]));

        foreach ($titles->take(5) as $title) {
            $mail->line('• '.$title);
        }

        return $mail
            ->lineIf($titles->count() > 5, __('And :count more.', ['count' => $titles->count() - 5]))
            ->action(__('See matching places'), route('listings.search', $this->savedSearch->filters))
            ->line(__('You can remove saved searches from your account at any time.'));
    }

    /**
     * Skip the email if every match was taken down before it could be sent.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Listing::query()->whereKey($this->listingIds)->published()->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry('search', 'New places for “:name”', ['name' => $this->savedSearch->name], 'listings.search', $this->savedSearch->filters);
    }
}
