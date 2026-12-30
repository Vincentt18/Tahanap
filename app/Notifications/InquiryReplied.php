<?php

namespace App\Notifications;

use App\Models\InquiryReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InquiryReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public InquiryReply $reply)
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
        $inquiry = $this->reply->inquiry;

        return (new MailMessage)
            ->subject(__('New reply about :title', ['title' => $inquiry->listing->title]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__(':name replied to the inquiry about :title.', [
                'name' => $this->reply->author->name,
                'title' => $inquiry->listing->title,
            ]))
            ->action(__('Read the reply'), route('inquiries.show', $inquiry));
    }
}
