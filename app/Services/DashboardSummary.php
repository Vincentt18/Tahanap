<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Models\Inquiry;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\MoveIn;
use App\Models\PlaceSuggestion;
use App\Models\User;
use App\Models\VisitRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardSummary
{
    private const int LIST_LIMIT = 8;

    private const int ADMIN_LIST_LIMIT = 6;

    public function __construct(private EmailHealth $emailHealth, private SiteBackup $siteBackup, private FailedEmails $failedEmails) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return match ($user->role) {
            'tenant' => $this->forTenant($user),
            'landlord' => $this->forLandlord($user),
            'admin' => [...$this->waitingCounts($user), ...$this->forAdmin()],
        };
    }

    /**
     * How many things wait for this person, for the menu and the dashboard.
     *
     * @return array<string, int>
     */
    public function waitingCounts(User $user): array
    {
        return match ($user->role) {
            'tenant' => ['newReplyCount' => $user->inquiries()->withNewReplyForTenant()->count()],
            'landlord' => [
                'inquiriesToOpenCount' => $this->inquiriesFor($user)
                    ->where(fn (Builder $query) => $query->where('status', 'new')->orWhere(fn (Builder $replyQuery) => $replyQuery->withNewReplyForLandlord()))
                    ->count(),
                'visitsToConfirmCount' => $this->visitsToConfirm($user)->count(),
            ],
            'admin' => [
                'pendingListingCount' => Listing::query()->awaitingReview()->count(),
                'openReportCount' => ListingReport::query()->where('status', 'open')->count() + ConversationReport::query()->where('status', 'open')->count(),
                'pendingVerificationCount' => $this->pendingVerifications()->count(),
                'visitDisagreementCount' => VisitRequest::query()->disputed()->count(),
                'openSuggestionCount' => PlaceSuggestion::query()->where('status', 'open')->count(),
            ],
            default => [],
        };
    }

    /**
     * @return Builder<Inquiry>
     */
    private function inquiriesFor(User $landlord): Builder
    {
        return Inquiry::query()->whereHas('listing', fn (Builder $query) => $query->where('user_id', $landlord->getKey()));
    }

    /**
     * @return Builder<VisitRequest>
     */
    private function visitsToConfirm(User $landlord): Builder
    {
        return VisitRequest::query()
            ->whereHas('listing', fn (Builder $query) => $query->where('user_id', $landlord->getKey()))
            ->upcoming()
            ->where('status', 'pending');
    }

    /**
     * @return Builder<LandlordVerification>
     */
    private function pendingVerifications(): Builder
    {
        return LandlordVerification::query()
            ->where('status', 'pending')
            ->whereHas('landlord', fn (Builder $query) => $query->where('role', 'landlord'));
    }

    /**
     * @return array<string, mixed>
     */
    private function forTenant(User $tenant): array
    {
        $listing = ['listing:id,user_id,title,slug,status,paused_at', 'listing.landlord:id,role,suspended_at', 'listing.coverPhoto'];
        $savedListings = $tenant->favoriteListings()->published();

        return [
            ...$this->waitingCounts($tenant),
            'nextVisit' => $tenant->visitRequests()->with(['listing.landlord', 'listing.coverPhoto', 'room:id,name'])->upcoming()->oldest('requested_at')->first(),
            'upcomingVisitCount' => $tenant->visitRequests()->upcoming()->count(),
            'savedCount' => (clone $savedListings)->count(),
            'savedListings' => $savedListings->with('coverPhoto')->withMin('rooms as minimum_rent', 'monthly_rent')->orderByDesc('favorites.created_at')->limit(4)->get(),
            'tenantInquiries' => $tenant->inquiries()
                ->with($listing)
                ->withCount('replies')
                ->newRepliesFirstForTenant()
                ->limit(self::LIST_LIMIT)
                ->get(),
            'tenantVisitRequests' => $tenant->visitRequests()
                ->with($listing)
                ->latest('requested_at')
                ->limit(self::LIST_LIMIT)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forLandlord(User $landlord): array
    {
        $newInquiries = $this->inquiriesFor($landlord)->where('status', 'new');
        $visitsToConfirm = $this->visitsToConfirm($landlord);
        $listingsWithoutPhotos = $landlord->listings()->whereDoesntHave('photos', fn (Builder $query) => $query->where('kind', 'image'));

        return [
            'newInquiryCount' => $newInquiries->count(),
            'newReplyCount' => $this->inquiriesFor($landlord)->withNewReplyForLandlord()->count(),
            'visitsToConfirmCount' => (clone $visitsToConfirm)->count(),
            'listingsWithoutPhotosCount' => $listingsWithoutPhotos->count(),
            'listingCount' => $landlord->listings()->count(),
            'newInquiries' => $newInquiries->with(['tenant:id,name', 'listing:id,title'])->latest()->limit(5)->get(),
            'visitsToConfirm' => $visitsToConfirm->with(['tenant:id,name', 'listing:id,title'])->oldest('requested_at')->limit(5)->get(),
            'listingsWithoutPhotos' => $listingsWithoutPhotos->latest()->limit(5)->get(['id', 'title']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forAdmin(): array
    {
        return [
            'emailWarning' => $this->emailHealth->warning(),
            'canCheckEmail' => ! $this->emailHealth->isTurnedOff(),
            'failedEmailCount' => $this->failedEmails->count(),
            'isBackupOverdue' => $this->siteBackup->isOverdue(),
            'waitingItems' => $this->oldestWaitingItems(),
            'moveInCount' => MoveIn::query()->count(),
            'recentActions' => AdminAction::query()->latest('id')->limit(self::ADMIN_LIST_LIMIT)->get(),
        ];
    }

    /**
     * What has waited longest for an admin, from every queue.
     *
     * @return Collection<int, array{icon: string, title: string, label: string, since: CarbonInterface, url: string}>
     */
    private function oldestWaitingItems(): Collection
    {
        $oldest = fn (Builder $query, string $column = 'created_at'): Collection => $query->oldest($column)->limit(self::ADMIN_LIST_LIMIT)->get()->toBase();

        return collect()
            ->concat($oldest(Listing::query()->awaitingReview())->map(fn (Listing $listing): array => [
                'icon' => 'list',
                'title' => $listing->title,
                'label' => __('Listing to review'),
                'since' => $listing->created_at,
                'url' => route('admin.listings.index', ['listing' => $listing->getKey()]),
            ]))
            ->concat($oldest(ListingReport::query()->where('status', 'open')->with('listing:id,title'))->map(fn (ListingReport $report): array => [
                'icon' => 'flag',
                'title' => $report->listing->title,
                'label' => __('Open report'),
                'since' => $report->created_at,
                'url' => route('admin.reports.index'),
            ]))
            ->concat($oldest(ConversationReport::query()->where('status', 'open')->with('reportedUser:id,name'))->map(fn (ConversationReport $report): array => [
                'icon' => 'message',
                'title' => $report->reportedUser->name,
                'label' => __('Reported conversation'),
                'since' => $report->created_at,
                'url' => route('admin.reports.index').'#conversation-reports',
            ]))
            ->concat($oldest(PlaceSuggestion::query()->where('status', 'open'))->map(fn (PlaceSuggestion $suggestion): array => [
                'icon' => 'pin',
                'title' => $suggestion->name,
                'label' => __('Suggested place'),
                'since' => $suggestion->created_at,
                'url' => route('admin.reference-points.index'),
            ]))
            ->concat($oldest($this->pendingVerifications()->with('landlord:id,name'))->map(fn (LandlordVerification $verification): array => [
                'icon' => 'shield',
                'title' => $verification->landlord->name,
                'label' => __('Landlord to verify'),
                'since' => $verification->created_at,
                'url' => route('admin.verifications.index'),
            ]))
            ->concat($oldest(VisitRequest::query()->disputed()->with('listing:id,title'), 'requested_at')->map(fn (VisitRequest $visitRequest): array => [
                'icon' => 'calendar',
                'title' => $visitRequest->listing->title,
                'label' => __('Visit disagreement'),
                'since' => $visitRequest->requested_at,
                'url' => route('admin.visits.index'),
            ]))
            ->sortBy('since')
            ->take(self::ADMIN_LIST_LIMIT)
            ->values();
    }
}
