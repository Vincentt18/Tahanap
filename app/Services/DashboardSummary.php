<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\LandlordVerification;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Database\Eloquent\Builder;

class DashboardSummary
{
    private const int LIST_LIMIT = 8;

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return match ($user->role) {
            'tenant' => $this->forTenant($user),
            'landlord' => $this->forLandlord($user),
            'admin' => $this->forAdmin(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function forTenant(User $tenant): array
    {
        $listing = ['listing:id,user_id,title,slug,status,paused_at', 'listing.landlord:id,suspended_at'];

        return [
            'nextVisit' => $tenant->visitRequests()->with('listing:id,title')->upcoming()->oldest('requested_at')->first(),
            'newReplyCount' => $tenant->inquiries()->withNewReplyForTenant()->count(),
            'savedCount' => $tenant->favoriteListings()->published()->count(),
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
        $ownListings = fn (Builder $query) => $query->where('user_id', $landlord->getKey());
        $newInquiries = Inquiry::query()->whereHas('listing', $ownListings)->where('status', 'new');
        $newReplies = Inquiry::query()->whereHas('listing', $ownListings)->withNewReplyForLandlord();
        $visitsToConfirm = VisitRequest::query()->whereHas('listing', $ownListings)->upcoming()->where('status', 'pending');
        $listingsWithoutPhotos = $landlord->listings()->whereDoesntHave('photos', fn (Builder $query) => $query->where('kind', 'image'));

        return [
            'newInquiryCount' => $newInquiries->count(),
            'newReplyCount' => $newReplies->count(),
            'visitsToConfirmCount' => $visitsToConfirm->count(),
            'listingsWithoutPhotosCount' => $listingsWithoutPhotos->count(),
            'listingCount' => $landlord->listings()->count(),
            'newInquiries' => $newInquiries->with(['tenant:id,name', 'listing:id,title'])->latest()->limit(5)->get(),
            'visitsToConfirm' => $visitsToConfirm->with(['tenant:id,name', 'listing:id,title'])->oldest('requested_at')->limit(5)->get(),
            'listingsWithoutPhotos' => $listingsWithoutPhotos->latest()->limit(5)->get(['id', 'title']),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function forAdmin(): array
    {
        return [
            'pendingListingCount' => Listing::query()->where('status', 'pending')->count(),
            'openReportCount' => ListingReport::query()->where('status', 'open')->count(),
            'pendingVerificationCount' => LandlordVerification::query()
                ->where('status', 'pending')
                ->whereHas('landlord', fn (Builder $query) => $query->where('role', 'landlord'))
                ->count(),
            'visitDisagreementCount' => VisitRequest::query()->disputed()->count(),
        ];
    }
}
