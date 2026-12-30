<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLandlordInquiryRequest;
use App\Http\Requests\UpdateLandlordVisitRequestRequest;
use App\Models\Inquiry;
use App\Models\MoveIn;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestAnswered;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function index(Request $request): View
    {
        $landlordId = $request->user()->getKey();
        $relations = ['tenant:id,name,email', 'listing:id,title,slug,user_id', 'listing.rooms', 'room:id,name'];
        $inquiries = Inquiry::query()
            ->whereHas('listing', fn (Builder $query) => $query->where('user_id', $landlordId))
            ->with($relations)
            ->withCount('replies')
            ->markNewRepliesForLandlord()
            ->latest()
            ->paginate(10, ['*'], 'inquiries_page');
        $visitRequests = VisitRequest::query()
            ->whereHas('listing', fn (Builder $query) => $query->where('user_id', $landlordId))
            ->with($relations)
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'visits_page');

        return view('landlord.engagement.index', [
            'inquiries' => $inquiries,
            'visitRequests' => $visitRequests,
            'moveIns' => MoveIn::query()
                ->whereIn('listing_id', $inquiries->pluck('listing_id')->merge($visitRequests->pluck('listing_id'))->unique())
                ->whereNotNull('user_id')
                ->with('room:id,name')
                ->get()
                ->keyBy(fn (MoveIn $moveIn): string => "{$moveIn->listing_id}-{$moveIn->user_id}"),
        ]);
    }

    public function updateInquiry(
        UpdateLandlordInquiryRequest $request,
        Inquiry $inquiry,
    ): RedirectResponse {
        $inquiry->update($request->validated());

        return redirect()
            ->route('landlord.inquiries.index')
            ->with('status', 'Inquiry status updated.');
    }

    public function updateVisitRequest(
        UpdateLandlordVisitRequestRequest $request,
        VisitRequest $visitRequest,
    ): RedirectResponse {
        if ($visitRequest->status === 'confirmed' && $visitRequest->requested_at->isPast()) {
            return redirect()
                ->route('landlord.inquiries.index')
                ->withErrors(['visit' => __('A confirmed visit cannot be changed after it has taken place.')]);
        }

        if ($visitRequest->status === 'cancelled') {
            return redirect()
                ->route('landlord.inquiries.index')
                ->withErrors(['visit' => __('This visit was cancelled, so it cannot be changed.')]);
        }

        if ($request->hasOldVisitTime()) {
            return redirect()
                ->route('landlord.inquiries.index')
                ->withErrors(['visit' => __('The tenant changed the visit time. Please check the new time and answer again.')]);
        }

        $visitRequest->update($request->safe()->only('status'));

        if ($visitRequest->wasChanged('status')) {
            $visitRequest->tenant->notify(new VisitRequestAnswered($visitRequest, $visitRequest->status));
        }

        return redirect()
            ->route('landlord.inquiries.index')
            ->with('status', 'Visit request status updated.');
    }
}
