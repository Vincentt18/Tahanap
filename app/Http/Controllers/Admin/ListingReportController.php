<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Models\ListingReport;
use App\Notifications\ListingReviewed;
use App\Services\VisitCancellation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ListingReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports.index', [
            'reports' => ListingReport::query()
                ->where('status', 'open')
                ->with(['listing.landlord:id,name,email', 'reporter:id,name,email'])
                ->oldest('updated_at')
                ->paginate(10),
            'conversationReports' => ConversationReport::query()
                ->where('status', 'open')
                ->with(['reportedUser:id,name,email,role,suspended_at', 'reporter:id,name,email'])
                ->oldest('updated_at')
                ->paginate(10, ['*'], 'conversations_page'),
        ]);
    }

    public function dismiss(Request $request, ListingReport $report): RedirectResponse
    {
        abort_unless($report->status === 'open', 409, 'This report was already handled.');

        DB::transaction(function () use ($request, $report): void {
            $report->update(['status' => 'dismissed']);
            AdminAction::record($request->user(), 'report_dismissed', $report->listing->title, $report->details);
        });

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Report dismissed.');
    }

    public function takeDown(RejectListingRequest $request, ListingReport $report, VisitCancellation $visitCancellation): RedirectResponse
    {
        abort_unless($report->status === 'open', 409, 'This report was already handled.');

        $reason = $request->validated('rejection_reason');
        $report->load('listing.landlord');

        DB::transaction(function () use ($request, $report, $reason, $visitCancellation): void {
            $cancelledVisitCount = $visitCancellation->cancelForListing($report->listing, isRemovedByAdmin: true);
            $report->listing->reject($reason);
            $report->listing->reports()->where('status', 'open')->update(['status' => 'resolved']);
            AdminAction::record($request->user(), 'listing_taken_down', $report->listing->title, $reason);
            $report->listing->landlord->notify(new ListingReviewed($report->listing, 'rejected', $reason, $cancelledVisitCount > 0));
        });

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Listing taken down and the landlord was notified.');
    }
}
