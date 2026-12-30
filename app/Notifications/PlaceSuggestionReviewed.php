<?php

namespace App\Notifications;

use App\Models\ReferencePoint;
use App\Notifications\Concerns\ShowsInBell;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PlaceSuggestionReviewed extends Notification implements ShouldQueue
{
    use Queueable, ShowsInBell;

    public bool $deleteWhenMissingModels = true;

    /**
     * @param  ReferencePoint|null  $referencePoint  The added place, or null when it was not added.
     */
    public function __construct(public string $placeName, public ?ReferencePoint $referencePoint = null)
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
        return $this->referencePoint === null
            ? $this->bellEntry('pin', 'We could not add :name to the search', ['name' => $this->placeName], 'listings.search')
            : $this->bellEntry('pin', 'You can now search for rooms near :name', ['name' => $this->referencePoint->name], 'listings.search', [
                'reference_point_id' => $this->referencePoint->getKey(),
                'sort' => 'distance',
            ]);
    }
}
