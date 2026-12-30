<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConversationReportRequest;
use App\Models\ConversationReport;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;

class ConversationReportController extends Controller
{
    public function store(StoreConversationReportRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $userId = $request->user()->getKey();

        ConversationReport::query()->updateOrCreate(
            ['inquiry_id' => $inquiry->getKey(), 'user_id' => $userId],
            [
                'reported_user_id' => $userId === $inquiry->user_id ? $inquiry->listing->user_id : $inquiry->user_id,
                'reason' => $request->validated('report_reason'),
                'details' => $request->validated('report_details'),
                'transcript' => $inquiry->transcript(ConversationReport::MAX_COPIED_MESSAGES),
                'status' => 'open',
            ],
        );

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('status', 'Thank you. An admin will review your report.');
    }
}
