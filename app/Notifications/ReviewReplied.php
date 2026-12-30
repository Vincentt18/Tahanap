<?php

namespace App\Notifications;

use App\Models\Review;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReviewReplied extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Review $review)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->bellEntry(
            'message',
            'The landlord replied to your review of :title',
            ['title' => $this->review->listing->title],
            'listings.show',
            $this->review->listing->slug,
            '#reviews',
        );
    }
}
