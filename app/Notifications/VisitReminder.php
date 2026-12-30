<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VisitReminder extends Notification implements ShouldQueue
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
     * Skip a reminder that waited too long or whose visit was changed in the meantime.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->visitRequest->status === 'confirmed' && $this->visitRequest->requested_at->isFuture();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $listing = $this->visitRequest->listing;
        $room = $this->visitRequest->room;
        $details = [
            'title' => $listing->title,
            'time' => $this->visitRequest->requested_at->format('M j, Y g:i A'),
            'name' => $this->visitRequest->tenant->name,
        ];
        $isTenant = $this->isTenant($notifiable);

        return (new MailMessage)
            ->subject(__('Visit reminder: :title', $details))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($isTenant
                ? __('You have a confirmed visit to :title on :time.', $details)
                : __(':name will visit :title on :time.', $details))
            ->lineIf($isTenant, __('Address: :address', ['address' => $listing->address]))
            ->lineIf($room !== null, __('Room: :name', ['name' => $room?->name]))
            ->line($isTenant
                ? __('If you cannot go, please reschedule or cancel so the landlord does not wait.')
                : __('If you cannot meet them, please decline the visit so they do not travel for nothing.'))
            ->action(__('View the visit'), route($this->routeName($notifiable)));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry(
            'clock',
            'Visit reminder: :title, :time',
            ['title' => $this->visitRequest->listing->title, 'time' => $this->visitRequest->requested_at->format('M j, g:i A')],
            $this->routeName($notifiable),
        );
    }

    private function isTenant(object $notifiable): bool
    {
        return $notifiable->getKey() === $this->visitRequest->user_id;
    }

    private function routeName(object $notifiable): string
    {
        return $this->isTenant($notifiable) ? 'tenant.dashboard' : 'landlord.inquiries.index';
    }
}
