<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\ListingReport;
use App\Notifications\ListingReviewed;
use Illuminate\Http\RedirectResponse;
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
        ]);
    }

    public function dismiss(ListingReport $report): RedirectResponse
    {
        $report->update(['status' => 'dismissed']);

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Report dismissed.');
    }

    public function takeDown(RejectListingRequest $request, ListingReport $report): RedirectResponse
    {
        abort_unless($report->status === 'open', 409, 'This report was already handled.');

        $reason = $request->validated('rejection_reason');

        DB::transaction(function () use ($report, $reason): void {
            $report->listing->reject($reason);
            $report->listing->reports()->where('status', 'open')->update(['status' => 'resolved']);
            $report->listing->landlord->notify(new ListingReviewed($report->listing, 'rejected', $reason));
        });

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Listing taken down and the landlord was notified.');
    }
}
