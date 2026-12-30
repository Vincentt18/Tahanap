<?php

namespace App\Notifications;

use App\Models\MoveIn;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MarkedAsMovedIn extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public MoveIn $moveIn)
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
            'home',
            'The landlord marked you as moved in at :title',
            ['title' => $this->moveIn->listing->title],
            'listings.show',
            $this->moveIn->listing->slug,
        );
    }
}
