<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Listing;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function create(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.rooms.create', compact('listing'));
    }

    public function store(StoreRoomRequest $request, Listing $listing): RedirectResponse
    {
        $listing->rooms()->create($request->validated());
        $this->requestReviewIfNeeded($listing);

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Room added.');
    }

    public function edit(Listing $listing, Room $room): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.rooms.edit', compact('listing', 'room'));
    }

    public function update(UpdateRoomRequest $request, Listing $listing, Room $room): RedirectResponse
    {
        $room->update($request->validated());
        $this->requestReviewIfNeeded($listing);

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Room updated.');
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
     * Room changes keep an approved listing public while it still has a room.
     */
    private function requestReviewIfNeeded(Listing $listing): void
    {
        if ($listing->status !== 'approved' || $listing->rooms()->doesntExist()) {
            $listing->requestReview();
        }
    }
}
