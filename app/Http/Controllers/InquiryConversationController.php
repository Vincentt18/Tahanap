<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryReplyRequest;
use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\MoveIn;
use App\Models\User;
use App\Notifications\InquiryReplied;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InquiryConversationController extends Controller
{
    private const int MAX_LISTED_CONVERSATIONS = 20;

    public function show(Request $request, Inquiry $inquiry): View
    {
        Gate::authorize('participate', $inquiry);

        $inquiry->load([
            'tenant:id,name,email,suspended_at',
            'listing.landlord:id,name,role,suspended_at',
            'listing.coverPhoto',
            'listing.rooms',
            'room:id,name,monthly_rent',
            'replies' => fn ($query) => $query->oldest('id'),
            'replies.author:id,name',
        ]);
        $inquiry->markRepliesSeenBy($request->user(), (int) $inquiry->replies->last()?->getKey());

        return view('inquiries.show', [
            'inquiry' => $inquiry,
            'replyProblem' => $inquiry->replyProblem(),
            'hasOpenReport' => ConversationReport::query()
                ->whereBelongsTo($inquiry)
                ->whereBelongsTo($request->user(), 'reporter')
                ->where('status', 'open')
                ->exists(),
            'moveIn' => MoveIn::query()->whereBelongsTo($inquiry->listing)->whereBelongsTo($inquiry->tenant, 'tenant')->first(),
            'conversations' => $this->recentConversations($request->user()),
        ]);
    }

    /**
     * @return Collection<int, Inquiry>
     */
    private function recentConversations(User $user): Collection
    {
        $query = $user->role === 'landlord'
            ? Inquiry::query()
                ->whereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('user_id', $user->getKey()))
                ->markNewRepliesForLandlord()
                ->latest()
                ->latest('id')
            : $user->inquiries()->newRepliesFirstForTenant();

        return $query
            ->with(['tenant:id,name', 'listing:id,title', 'listing.coverPhoto'])
            ->limit(self::MAX_LISTED_CONVERSATIONS)
            ->get();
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
