<?php

namespace App\Services;

use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\InquiryReply;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\MoveIn;
use App\Models\Photo;
use App\Models\PlaceSuggestion;
use App\Models\Review;
use App\Models\Room;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\VisitRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Collects what a person may download about their own account.
 */
class PersonalData
{
    /**
     * Each section holds entries, and each entry holds labels with their values.
     *
     * @return array<string, list<array<string, string|null>>>
     */
    public function for(User $user): array
    {
        $ownsListing = fn (Builder $query): Builder => $query->whereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('user_id', $user->getKey()));
        $isParticipant = fn (Builder $query): Builder => $query->where('user_id', $user->getKey())->orWhere($ownsListing);

        $sections = [
            __('Account') => collect([$this->account($user)]),
            __('Listings') => $user->listings()->with(['rooms', 'amenities', 'photos'])->oldest('id')->get()->map($this->listing(...)),
            __('Conversations') => Inquiry::query()->where($isParticipant)->with(['listing:id,title', 'tenant:id,name', 'replies.author:id,name'])->oldest('id')->get()->map($this->conversation(...)),
            __('Visit requests') => VisitRequest::query()->where($isParticipant)->with(['listing:id,title', 'tenant:id,name'])->oldest('requested_at')->get()->map($this->visit(...)),
            __('Move-ins') => MoveIn::query()->where($isParticipant)->with(['listing:id,title', 'tenant:id,name', 'room:id,name'])->oldest('moved_in_on')->get()->map(fn (MoveIn $moveIn): array => [
                __('Listing') => $moveIn->listing->title,
                __('Tenant') => $moveIn->tenant?->name,
                __('Room') => $moveIn->room?->name,
                __('Move-in date') => $moveIn->moved_in_on->format('M j, Y'),
            ]),
            __('Reviews') => Review::query()->where($isParticipant)->with(['listing:id,title', 'author:id,name'])->oldest('id')->get()->map(fn (Review $review): array => [
                __('Listing') => $review->listing->title,
                __('Written by') => $review->author->name,
                __('Rating') => "{$review->rating}/5",
                __('Comment') => $review->comment,
                __('Landlord reply') => $review->landlord_reply,
                __('Date') => $this->time($review->created_at),
            ]),
            __('Saved rooms') => $user->favoriteListings()->orderBy('favorites.id')->get()->map(fn (Listing $listing): array => [__('Listing') => $listing->title]),
            __('Saved searches') => $user->savedSearches()->oldest('id')->get()->map(fn (SavedSearch $savedSearch): array => [
                __('Name') => $savedSearch->name,
                __('Filters') => http_build_query($savedSearch->filters, arg_separator: "\n"),
            ]),
            __('Reports you sent') => $this->reports($user),
            __('Suggested places') => PlaceSuggestion::query()->whereBelongsTo($user, 'suggestedBy')->oldest('id')->get()->map(fn (PlaceSuggestion $suggestion): array => [
                __('Place') => $suggestion->name,
                __('Address') => $suggestion->address,
                __('Date') => $this->time($suggestion->created_at),
            ]),
            __('Verification documents') => $user->verifications()->oldest('id')->get()->map(fn (LandlordVerification $verification): array => [
                __('Document') => __(LandlordVerification::DOCUMENT_TYPES[$verification->document_type] ?? $verification->document_type),
                __('Status') => __(ucfirst($verification->status)),
                __('Date') => $this->time($verification->created_at),
            ]),
        ];

        return array_map(fn (Collection $entries): array => $entries->values()->all(), $sections);
    }

    /**
     * @return array<string, string|null>
     */
    private function account(User $user): array
    {
        return [
            __('Name') => $user->name,
            __('Email') => $user->email,
            __('Phone') => $user->phone,
            __('Role') => __(ucfirst($user->role)),
            __('Language') => $user->locale === 'fil' ? 'Filipino' : 'English',
            __('Joined') => $this->time($user->created_at),
            __('Email verified') => $this->time($user->email_verified_at),
            __('Privacy Notice accepted') => $this->time($user->privacy_accepted_at),
            __('Landlord verified') => $this->time($user->landlord_verified_at),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function listing(Listing $listing): array
    {
        return [
            __('Listing name') => $listing->title,
            __('About the place') => $listing->description,
            __('Address') => "{$listing->address}, {$listing->neighborhood}",
            __('Coordinates') => "{$listing->latitude}, {$listing->longitude}",
            __('Status') => __(ucfirst($listing->status)),
            __('Rooms') => $listing->rooms->map(fn (Room $room): string => "{$room->name} · ".__(ucfirst($room->room_type)).' · ₱'.number_format($room->monthly_rent).' / '.__('month'))->implode("\n"),
            __('Amenities') => $listing->amenities->map(fn ($amenity): string => __($amenity->name))->implode(', '),
            __('Photos') => $listing->photos->map(fn (Photo $photo): string => $photo->url())->implode("\n"),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function conversation(Inquiry $inquiry): array
    {
        $messages = $inquiry->replies->sortBy('id')->map(fn (InquiryReply $reply): string => "{$reply->author->name} ({$this->time($reply->created_at)}):\n{$reply->message}");

        return [
            __('Listing') => $inquiry->listing->title,
            __('Messages') => $messages->prepend("{$inquiry->tenant->name} ({$this->time($inquiry->created_at)}):\n{$inquiry->message}")->implode("\n\n"),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function visit(VisitRequest $visitRequest): array
    {
        return [
            __('Listing') => $visitRequest->listing->title,
            __('Tenant') => $visitRequest->tenant->name,
            __('Date') => $this->time($visitRequest->requested_at),
            __('Status') => __(ucfirst($visitRequest->status)),
            __('Message') => $visitRequest->message,
        ];
    }

    /**
     * @return Collection<int, array<string, string|null>>
     */
    private function reports(User $user): Collection
    {
        $entry = fn (string $about, string $reason, ListingReport|ConversationReport $report): array => [
            __('About') => $about,
            __('Reason') => __($reason),
            __('Details') => $report->details,
            __('Date') => $this->time($report->created_at),
        ];

        return ListingReport::query()->whereBelongsTo($user, 'reporter')->with('listing:id,title')->oldest('id')->get()->toBase()
            ->map(fn (ListingReport $report): array => $entry($report->listing->title, ListingReport::REASONS[$report->reason] ?? $report->reason, $report))
            ->concat(ConversationReport::query()->whereBelongsTo($user, 'reporter')->with('reportedUser:id,name')->oldest('id')->get()->toBase()
                ->map(fn (ConversationReport $report): array => $entry($report->reportedUser->name, ConversationReport::REASONS[$report->reason] ?? $report->reason, $report)));
    }

    private function time(?CarbonInterface $time): ?string
    {
        return $time?->format('M j, Y g:i A');
    }
}
