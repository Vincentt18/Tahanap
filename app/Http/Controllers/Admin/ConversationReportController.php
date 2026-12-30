<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuspendUserRequest;
use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Services\AccountSuspension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationReportController extends Controller
{
    public function dismiss(Request $request, ConversationReport $report): RedirectResponse
    {
        abort_unless($report->status === 'open', 409, 'This report was already handled.');

        DB::transaction(function () use ($request, $report): void {
            $report->update(['status' => 'dismissed']);
            AdminAction::record($request->user(), 'report_dismissed', $report->reportedUser->historyName(), $report->details);
        });

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Report dismissed.');
    }

    public function suspend(SuspendUserRequest $request, ConversationReport $report, AccountSuspension $accountSuspension): RedirectResponse
    {
        abort_unless($report->status === 'open', 409, 'This report was already handled.');
        $reportedUser = $report->reportedUser;
        abort_if($reportedUser->role === 'admin', 409, __('Admin accounts cannot be suspended. Change the role first.'));
        abort_if($reportedUser->isSuspended(), 409, __('This account is already suspended.'));

        $accountSuspension->suspend($reportedUser, $request->user(), $request->validated('suspension_reason'));

        return redirect()
            ->route('admin.reports.index')
            ->with('status', 'Account suspended.');
    }
}
