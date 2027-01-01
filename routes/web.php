<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ConversationReportController as AdminConversationReportController;
use App\Http\Controllers\Admin\EmailCheckController;
use App\Http\Controllers\Admin\FailedEmailController;
use App\Http\Controllers\Admin\FeaturedListingController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\LandlordVerificationController as AdminLandlordVerificationController;
use App\Http\Controllers\Admin\ListingApprovalController;
use App\Http\Controllers\Admin\ListingReportController as AdminListingReportController;
use App\Http\Controllers\Admin\PlaceSuggestionController as AdminPlaceSuggestionController;
use App\Http\Controllers\Admin\ReferencePointController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserSuspensionController;
use App\Http\Controllers\Admin\VisitDisagreementController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\ConversationReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpAssistantController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryConversationController;
use App\Http\Controllers\Landlord\EngagementController;
use App\Http\Controllers\Landlord\ListingAvailabilityController;
use App\Http\Controllers\Landlord\ListingController as LandlordListingController;
use App\Http\Controllers\Landlord\MoveInController;
use App\Http\Controllers\Landlord\PhotoController as LandlordPhotoController;
use App\Http\Controllers\Landlord\RoomController as LandlordRoomController;
use App\Http\Controllers\Landlord\StatisticsController;
use App\Http\Controllers\Landlord\VerificationController as LandlordVerificationController;
use App\Http\Controllers\Landlord\VisitingHoursController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ListingReportController;
use App\Http\Controllers\ListingSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PersonalDataController;
use App\Http\Controllers\PlaceSuggestionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicListingController;
use App\Http\Controllers\ReviewReplyController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Tenant\FavoriteController;
use App\Http\Controllers\Tenant\InquiryController as TenantInquiryController;
use App\Http\Controllers\Tenant\ReviewController as TenantReviewController;
use App\Http\Controllers\Tenant\SavedSearchController;
use App\Http\Controllers\Tenant\VisitRequestController as TenantVisitRequestController;
use App\Http\Controllers\VisitAttendanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/rooms', ListingSearchController::class)->name('listings.search');
Route::get('/rooms/{listing:slug}', [PublicListingController::class, 'show'])->name('listings.show');
Route::get('/compare', [ComparisonController::class, 'index'])->name('comparison.index');
Route::post('/compare/{listing}', [ComparisonController::class, 'store'])->name('comparison.store');
Route::delete('/compare/{listing}', [ComparisonController::class, 'destroy'])->name('comparison.destroy');

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/contact', 'contact')->name('contact');
Route::get('/help-assistant', HelpAssistantController::class)->name('help-assistant');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::post('/language', LanguageController::class)->name('language.update');

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth', 'role:tenant', 'verified'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{listing}', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{listing}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/inquiries', [TenantInquiryController::class, 'index'])->name('inquiries.index');
    Route::get('/saved-searches', [SavedSearchController::class, 'index'])->name('saved-searches.index');
    Route::post('/saved-searches', [SavedSearchController::class, 'store'])
        ->middleware('throttle:community')
        ->name('saved-searches.store');
    Route::delete('/saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy'])->name('saved-searches.destroy');
    Route::get('/visit-requests/{visitRequest}/edit', [TenantVisitRequestController::class, 'edit'])->name('visit-requests.edit');
    Route::patch('/visit-requests/{visitRequest}', [TenantVisitRequestController::class, 'update'])
        ->middleware('throttle:tenant-contact')
        ->name('visit-requests.update');
    Route::delete('/visit-requests/{visitRequest}', [TenantVisitRequestController::class, 'cancel'])->name('visit-requests.cancel');
    Route::post('/reviews/{listing:slug}', [TenantReviewController::class, 'store'])
        ->middleware('throttle:community')
        ->name('reviews.store');
    Route::delete('/reviews/{listing:slug}', [TenantReviewController::class, 'destroy'])->name('reviews.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/inquiries/{inquiry}', [InquiryConversationController::class, 'show'])->name('inquiries.show');
    Route::post('/inquiries/{inquiry}/replies', [InquiryConversationController::class, 'store'])
        ->middleware('throttle:community')
        ->name('inquiries.replies.store');
    Route::post('/inquiries/{inquiry}/reports', [ConversationReportController::class, 'store'])
        ->middleware('throttle:community')
        ->name('inquiries.reports.store');
    Route::get('/places/suggest', [PlaceSuggestionController::class, 'create'])->name('place-suggestions.create');
    Route::post('/places/suggest', [PlaceSuggestionController::class, 'store'])
        ->middleware('throttle:community')
        ->name('place-suggestions.store');
    Route::post('/rooms/{listing:slug}/reports', [ListingReportController::class, 'store'])
        ->middleware('throttle:community')
        ->name('listings.reports.store');
    Route::patch('/visit-requests/{visitRequest}/attendance', VisitAttendanceController::class)
        ->middleware('throttle:community')
        ->name('visit-requests.attendance');
    Route::put('/reviews/{review}/reply', [ReviewReplyController::class, 'update'])
        ->middleware('throttle:community')
        ->name('reviews.reply.update');
    Route::delete('/reviews/{review}/reply', [ReviewReplyController::class, 'destroy'])->name('reviews.reply.destroy');
});

Route::middleware(['auth', 'role:tenant', 'verified', 'throttle:tenant-contact'])->group(function () {
    Route::post('/rooms/{listing:slug}/inquiries', [TenantInquiryController::class, 'store'])
        ->name('tenant.inquiries.store');
    Route::post('/rooms/{listing:slug}/visit-requests', [TenantVisitRequestController::class, 'store'])
        ->name('tenant.visit-requests.store');
});

Route::middleware(['auth', 'role:landlord', 'verified'])->prefix('landlord')->name('landlord.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/statistics', StatisticsController::class)->name('statistics');
    Route::get('/inquiries', [EngagementController::class, 'index'])->name('inquiries.index');
    Route::patch('/inquiries/{inquiry}', [EngagementController::class, 'updateInquiry'])->name('inquiries.update');
    Route::patch('/visit-requests/{visitRequest}', [EngagementController::class, 'updateVisitRequest'])->name('visit-requests.update');
    Route::get('/verification', [LandlordVerificationController::class, 'show'])->name('verification.show');
    Route::post('/verification', [LandlordVerificationController::class, 'store'])
        ->middleware('throttle:community')
        ->name('verification.store');
    Route::patch('/listings/{listing}/availability', ListingAvailabilityController::class)->name('listings.availability');
    Route::get('/listings/{listing}/visiting-hours', [VisitingHoursController::class, 'edit'])->name('listings.visiting-hours.edit');
    Route::put('/listings/{listing}/visiting-hours', [VisitingHoursController::class, 'update'])->name('listings.visiting-hours.update');
    Route::resource('listings', LandlordListingController::class)->except(['show']);
    Route::resource('listings.rooms', LandlordRoomController::class)
        ->except(['index', 'show'])
        ->scoped();
    Route::post('listings/{listing}/move-ins', [MoveInController::class, 'store'])->name('listings.move-ins.store');
    Route::delete('listings/{listing}/move-ins/{moveIn}', [MoveInController::class, 'destroy'])
        ->scopeBindings()
        ->name('listings.move-ins.destroy');
    Route::patch('listings/{listing}/photos/{photo}', [LandlordPhotoController::class, 'update'])
        ->scopeBindings()
        ->name('listings.photos.update');
    Route::delete('listings/{listing}/photos/{photo}', [LandlordPhotoController::class, 'destroy'])
        ->scopeBindings()
        ->name('listings.photos.destroy');
});

Route::middleware(['auth', 'role:admin', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/listings/pending', [ListingApprovalController::class, 'index'])->name('listings.index');
    Route::post('/listings/{listing}/approve', [ListingApprovalController::class, 'approve'])->name('listings.approve');
    Route::post('/listings/{listing}/reject', [ListingApprovalController::class, 'reject'])->name('listings.reject');
    Route::get('/listings/featured', [FeaturedListingController::class, 'index'])->name('featured.index');
    Route::patch('/listings/{listing}/featured', [FeaturedListingController::class, 'update'])->name('featured.update');
    Route::get('/reports', [AdminListingReportController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}/dismiss', [AdminListingReportController::class, 'dismiss'])->name('reports.dismiss');
    Route::post('/reports/{report}/take-down', [AdminListingReportController::class, 'takeDown'])->name('reports.take-down');
    Route::patch('/conversation-reports/{report}/dismiss', [AdminConversationReportController::class, 'dismiss'])->name('conversation-reports.dismiss');
    Route::post('/conversation-reports/{report}/suspension', [AdminConversationReportController::class, 'suspend'])->name('conversation-reports.suspend');
    Route::patch('/place-suggestions/{suggestion}/dismiss', [AdminPlaceSuggestionController::class, 'dismiss'])->name('place-suggestions.dismiss');
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::get('/history', HistoryController::class)->name('history');
    Route::get('/backup', [BackupController::class, 'show'])->name('backup.show');
    Route::post('/backup', [BackupController::class, 'download'])
        ->middleware('throttle:6,1')
        ->name('backup.download');
    Route::post('/email-check', EmailCheckController::class)
        ->middleware('throttle:6,1')
        ->name('email-check');
    Route::post('/failed-emails', FailedEmailController::class)
        ->middleware('throttle:6,1')
        ->name('failed-emails.resend');
    Route::get('/visits', [VisitDisagreementController::class, 'index'])->name('visits.index');
    Route::patch('/visits/{visitRequest}', [VisitDisagreementController::class, 'update'])->name('visits.update');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role.update');
    Route::post('/users/{user}/suspension', [UserSuspensionController::class, 'store'])->name('users.suspend');
    Route::delete('/users/{user}/suspension', [UserSuspensionController::class, 'destroy'])->name('users.restore');
    Route::get('/verifications', [AdminLandlordVerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{verification}/document', [AdminLandlordVerificationController::class, 'document'])->name('verifications.document');
    Route::post('/verifications/{verification}/approve', [AdminLandlordVerificationController::class, 'approve'])->name('verifications.approve');
    Route::post('/verifications/{verification}/reject', [AdminLandlordVerificationController::class, 'reject'])->name('verifications.reject');
    Route::delete('/users/{user}/verify-landlord', [AdminUserController::class, 'unverifyLandlord'])->name('users.unverify');
    Route::resource('reference-points', ReferencePointController::class)->except(['show']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/download', PersonalDataController::class)
        ->middleware('throttle:6,1')
        ->name('profile.download');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllAsRead'])->name('notifications.read');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
});

require __DIR__.'/auth.php';

Route::fallback(fn () => abort(404));
