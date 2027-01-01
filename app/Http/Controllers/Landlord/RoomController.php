<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Listing;
use App\Models\Room;
use App\Services\ListingWarnings;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private ListingWarnings $listingWarnings) {}

    public function create(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.rooms.create', compact('listing'));
    }

    public function store(StoreRoomRequest $request, Listing $listing): RedirectResponse
    {
        $needsCheck = $this->saveAndCheck($listing, fn (): Room => $listing->rooms()->create($request->validated()));

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', $needsCheck ? 'Room added. An admin needs to check this change, so your listing is hidden until then.' : 'Room added.');
    }

    public function edit(Listing $listing, Room $room): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.rooms.edit', compact('listing', 'room'));
    }

    public function update(UpdateRoomRequest $request, Listing $listing, Room $room): RedirectResponse
    {
        $needsCheck = $this->saveAndCheck($listing, fn (): bool => $room->update($request->validated()));

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', $needsCheck ? 'Room updated. An admin needs to check this change, so your listing is hidden until then.' : 'Room updated.');
    }

    public function destroy(Listing $listing, Room $room): RedirectResponse
    {
        Gate::authorize('update', $listing);
        $room->delete();
        $this->requestReviewIfNeeded($listing);

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Room removed.');
    }

    /**
     * Save a room, and send a public listing back to an admin when the change causes a new warning.
     *
     * @param  Closure(): mixed  $save
     */
    private function saveAndCheck(Listing $listing, Closure $save): bool
    {
        if ($listing->status !== 'approved') {
            $save();
            $this->requestReviewIfNeeded($listing);

            return false;
        }

        return DB::transaction(function () use ($listing, $save): bool {
            $before = $this->listingWarnings->roomWarnings($listing->load('rooms'));
            $save();
            $needsCheck = $this->listingWarnings->hasNewRoomWarning($before, $this->listingWarnings->roomWarnings($listing->load('rooms')));

            if ($needsCheck) {
                $listing->requestReview();
            }

            return $needsCheck;
        });
    }

    /**
     * Room changes keep an approved listing public while it still has a room.
     */
    private function requestReviewIfNeeded(Listing $listing): void
    {
        if ($listing->status !== 'approved' || $listing->rooms()->doesntExist()) {
            $listing->requestReview();
        }
    }
}
