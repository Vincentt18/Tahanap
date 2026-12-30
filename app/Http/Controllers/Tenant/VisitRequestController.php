<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleVisitRequest;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Listing;
use App\Models\VisitRequest;
use App\Notifications\NewVisitRequestReceived;
use App\Notifications\VisitRequestCancelled;
use App\Notifications\VisitRequestRescheduled;
use App\Services\VisitSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class VisitRequestController extends Controller
{
    public function __construct(private VisitSchedule $visitSchedule) {}

    public function store(StoreVisitRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isPublished(), 404);

        $validated = $request->validated();
        $requestedAt = Carbon::parse($validated['requested_at']);
        $visitRequest = $this->visitSchedule->book(
            $listing,
            $request->user(),
            $requestedAt,
            fn (): VisitRequest => $request->user()->visitRequests()->create([
                'listing_id' => $listing->getKey(),
                'room_id' => $validated['visit_room_id'] ?? null,
                'requested_at' => $requestedAt,
                'message' => $validated['visit_message'] ?? null,
                'status' => 'pending',
                'consent_at' => now(),
            ]),
        );

        $listing->landlord->notify(new NewVisitRequestReceived($visitRequest));

        return back()->with('status', 'Your visit request was sent to the landlord.');
    }

    public function edit(Request $request, VisitRequest $visitRequest): View
    {
        $this->ensureCanReschedule($request, $visitRequest);

        return view('tenant.visit-requests.edit', [
            'visitRequest' => $visitRequest,
            'visitSlots' => $this->visitSchedule->openSlots($visitRequest->listing, $visitRequest),
        ]);
    }

    public function update(RescheduleVisitRequest $request, VisitRequest $visitRequest): RedirectResponse
    {
        $this->ensureCanReschedule($request, $visitRequest);

        $previousTime = $visitRequest->requested_at->format('M j, Y g:i A');
        $requestedAt = Carbon::parse($request->validated('requested_at'));
        $this->visitSchedule->book(
            $visitRequest->listing,
            $request->user(),
            $requestedAt,
            fn (): bool => $visitRequest->update(['requested_at' => $requestedAt, 'status' => 'pending']),
            $visitRequest,
        );

        $visitRequest->listing->landlord->notify(new VisitRequestRescheduled($visitRequest, $previousTime));

        return redirect()
            ->route('tenant.dashboard')
            ->with('status', 'New visit time sent. The landlord needs to confirm it.');
    }

    public function cancel(Request $request, VisitRequest $visitRequest): RedirectResponse
    {
        abort_unless($visitRequest->user_id === $request->user()->getKey(), 404);
        abort_unless($visitRequest->canBeCancelled(), 409, __('This visit can no longer be changed.'));

        $visitRequest->update(['status' => 'cancelled']);

        if (! $visitRequest->listing->landlord->isSuspended()) {
            $visitRequest->listing->landlord->notify(new VisitRequestCancelled($visitRequest));
        }

        return redirect()
            ->route('tenant.dashboard')
            ->with('status', 'Visit cancelled. The landlord was notified.');
    }

    private function ensureCanReschedule(Request $request, VisitRequest $visitRequest): void
    {
        abort_unless($visitRequest->user_id === $request->user()->getKey(), 404);
        abort_unless(
            $visitRequest->canBeRescheduled() && $visitRequest->listing->isPublished(),
            409,
            __('This visit can no longer be changed.'),
        );
    }
}
