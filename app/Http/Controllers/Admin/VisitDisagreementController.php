<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\VisitRequest;
use App\Notifications\VisitDisagreementSettled;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VisitDisagreementController extends Controller
{
    public function index(): View
    {
        return view('admin.visits.index', [
            'visitRequests' => VisitRequest::query()
                ->disputed()
                ->with(['tenant:id,name,email,phone', 'listing.landlord:id,name,email,phone', 'listing.reviews'])
                ->oldest('requested_at')
                ->oldest('id')
                ->paginate(10),
        ]);
    }

    /**
     * Settle whether the visit took place. A review without a real visit is removed.
     */
    public function update(Request $request, VisitRequest $visitRequest): RedirectResponse
    {
        $tookPlace = (bool) $request->validate(['took_place' => ['required', 'boolean']])['took_place'];
        abort_unless($visitRequest->isDisputed(), 409, __('This visit was already settled.'));

        DB::transaction(function () use ($request, $visitRequest, $tookPlace): void {
            $listing = $visitRequest->listing;
            $tenant = $visitRequest->tenant;
            $visitRequest->update(['attendance_decision' => $tookPlace]);
            $details = $tenant->historyName().' · '.$visitRequest->requested_at->format('M j, Y g:i A').' · '.($tookPlace ? 'Took place' : 'Did not take place');

            if (! $tenant->hasVisited($listing)) {
                $review = $listing->reviews()->whereBelongsTo($tenant, 'author')->first();
                if ($review !== null) {
                    $details .= "\n".$review->historyDetails();
                    $review->delete();
                }
            }

            AdminAction::record($request->user(), 'visit_decided', $listing->title, $details);

            foreach ([$tenant, $listing->landlord] as $person) {
                if (! $person->isSuspended()) {
                    $person->notify(new VisitDisagreementSettled($visitRequest));
                }
            }
        });

        return redirect()
            ->route('admin.visits.index')
            ->with('status', 'Decision saved. The tenant and landlord were notified.');
    }
}
