<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMoveInRequest;
use App\Models\Listing;
use App\Models\MoveIn;
use App\Services\MoveInRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MoveInController extends Controller
{
    public function __construct(private MoveInRecorder $moveInRecorder) {}

    public function store(StoreMoveInRequest $request, Listing $listing): RedirectResponse
    {
        $this->moveInRecorder->record(
            $listing,
            $request->tenant(),
            $request->integer('room_id'),
            $request->validated('moved_in_on'),
            $request->boolean('updates_room'),
        );

        return back(fallback: route('landlord.inquiries.index'))->with('status', 'Tenant marked as moved in.');
    }

    public function destroy(Listing $listing, MoveIn $moveIn): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $this->moveInRecorder->undo($moveIn);

        return back(fallback: route('landlord.inquiries.index'))->with('status', 'Move-in removed.');
    }
}
