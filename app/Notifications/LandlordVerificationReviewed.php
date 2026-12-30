<?php

namespace App\Notifications;

use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LandlordVerificationReviewed extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public string $status, public ?string $reason = null)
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
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        if ($this->status === 'approved') {
            return $mail
                ->subject(__('You are now a verified landlord'))
                ->line(__('Your document was approved. Tenants will see a verified badge on your listings.'))
                ->action(__('Manage your listings'), route('landlord.listings.index'));
        }

        return $mail
            ->subject(__('Your verification needs another document'))
            ->line(__('Your document was not accepted, and the file was deleted.'))
            ->line(__('Reason: :reason', ['reason' => $this->reason]))
            ->action(__('Send another document'), route('landlord.verification.show'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->status === 'approved'
            ? $this->bellEntry('check', 'You are now a verified landlord', [], 'landlord.verification.show')
            : $this->bellEntry('flag', 'Your verification needs another document', [], 'landlord.verification.show');
    }
}
