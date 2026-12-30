<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\MoveIn;
use App\Models\Room;
use App\Models\User;
use App\Notifications\MarkedAsMovedIn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveInRecorder
{
    /**
     * Record that a tenant moved in and, when asked, take the bed or room off the search.
     */
    public function record(Listing $listing, User $tenant, int $roomId, string $movedInOn, bool $updatesRoom): MoveIn
    {
        return DB::transaction(function () use ($listing, $tenant, $roomId, $movedInOn, $updatesRoom): MoveIn {
            Listing::query()->whereKey($listing->getKey())->lockForUpdate()->first();

            if ($listing->moveIns()->whereBelongsTo($tenant, 'tenant')->exists()) {
                throw ValidationException::withMessages(['tenant_id' => __('This tenant is already marked as moved in.')]);
            }

            $room = $listing->rooms()->lockForUpdate()->findOrFail($roomId);
            $moveIn = $listing->moveIns()->create([
                'user_id' => $tenant->getKey(),
                'room_id' => $room->getKey(),
                'moved_in_on' => $movedInOn,
                'changed_room' => $updatesRoom && $this->fill($room),
            ]);
            $tenant->notify(new MarkedAsMovedIn($moveIn));

            return $moveIn;
        });
    }

    /**
     * Remove a mistaken entry and give back the bed or room it took.
     */
    public function undo(MoveIn $moveIn): void
    {
        DB::transaction(function () use ($moveIn): void {
            $lockedMoveIn = MoveIn::query()->lockForUpdate()->find($moveIn->getKey());

            if ($lockedMoveIn === null) {
                return;
            }

            $room = $lockedMoveIn->changed_room ? $lockedMoveIn->room()->lockForUpdate()->first() : null;
            $room?->update($room->room_type === 'shared'
                ? ['occupied_beds' => max(0, $room->occupied_beds - 1)]
                : ['is_available' => true, 'available_from' => null]);
            $lockedMoveIn->delete();
        });
    }

    /**
     * @return bool Whether anything changed. A full or closed room stays as it is.
     */
    private function fill(Room $room): bool
    {
        if ($room->room_type === 'shared') {
            return ! $room->isFull() && $room->update(['occupied_beds' => $room->occupied_beds + 1]);
        }

        return $room->is_available && $room->update(['is_available' => false]);
    }
}
