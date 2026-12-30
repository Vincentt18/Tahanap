<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVisitAttendanceRequest;
use App\Models\VisitRequest;
use App\Notifications\VisitMarkedAsMissed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class VisitAttendanceController extends Controller
{
    /**
     * Save the tenant's or landlord's answer about whether a confirmed visit took place.
     */
    public function __invoke(StoreVisitAttendanceRequest $request, VisitRequest $visitRequest): RedirectResponse
    {
        abort_unless($visitRequest->canAnswerAttendance(), 409, __('This visit can no longer be changed.'));

        $attended = $request->boolean('attended');
        $listing = $visitRequest->listing;

        if ($request->user()->is($visitRequest->tenant)) {
            if (! $attended && $listing->reviews()->whereBelongsTo($visitRequest->tenant, 'author')->exists()) {
                throw ValidationException::withMessages(['attended' => __('Remove your review of this place first.')]);
            }

            $visitRequest->update(['tenant_attended' => $attended]);

            return $visitRequest->tookPlace() && $listing->isPublished()
                ? redirect(route('listings.show', $listing->slug).'#reviews')->with('status', 'Thank you. You can now review this place.')
                : back()->with('status', 'Your answer was saved.');
        }

        $visitRequest->update(['landlord_attended' => $attended]);

        if ($visitRequest->wasChanged('landlord_attended') && ! $attended
            && $visitRequest->tenant_attended !== false && ! $visitRequest->tenant->isSuspended()) {
            $visitRequest->tenant->notify(new VisitMarkedAsMissed($visitRequest));
        }

        return back()->with('status', 'Your answer was saved.');
    }
}
