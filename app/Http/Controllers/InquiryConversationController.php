<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryReplyRequest;
use App\Models\Inquiry;
use App\Notifications\InquiryReplied;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InquiryConversationController extends Controller
{
    public function show(Request $request, Inquiry $inquiry): View
    {
        Gate::authorize('participate', $inquiry);

        $inquiry->load([
            'tenant:id,name,email',
            'listing.landlord:id,name',
            'room:id,name',
            'replies' => fn ($query) => $query->oldest('id'),
            'replies.author:id,name',
        ]);
        $inquiry->markRepliesSeenBy($request->user(), (int) $inquiry->replies->last()?->getKey());

        return view('inquiries.show', ['inquiry' => $inquiry]);
    }

    public function store(StoreInquiryReplyRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $user = $request->user();
        $isLandlord = $inquiry->listing->user_id === $user->getKey();
        $reply = $inquiry->replies()->create([
            'user_id' => $user->getKey(),
            'message' => $request->validated('message'),
        ]);

        if ($isLandlord && $inquiry->status === 'new') {
            $inquiry->update(['status' => 'contacted']);
        }

        $recipient = $isLandlord ? $inquiry->tenant : $inquiry->listing->landlord;
        $recipient->notify(new InquiryReplied($reply));

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('status', 'Your reply was sent.');
    }
}
