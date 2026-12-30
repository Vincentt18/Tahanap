<?php

use App\Http\Controllers\Admin\ListingApprovalController;
use App\Http\Controllers\Admin\ReferencePointController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Landlord\EngagementController;
use App\Http\Controllers\Landlord\ListingController as LandlordListingController;
use App\Http\Controllers\Landlord\PhotoController as LandlordPhotoController;
use App\Http\Controllers\Landlord\RoomController as LandlordRoomController;
use App\Http\Controllers\ListingSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicListingController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\Tenant\FavoriteController;
use App\Http\Controllers\Tenant\InquiryController as TenantInquiryController;
use App\Http\Controllers\Tenant\VisitRequestController as TenantVisitRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/rooms', ListingSearchController::class)->name('listings.search');
Route::get('/rooms/{listing:slug}', [PublicListingController::class, 'show'])->name('listings.show');
Route::get('/compare', [ComparisonController::class, 'index'])->name('comparison.index');
Route::post('/compare/{listing}', [ComparisonController::class, 'store'])->name('comparison.store');
Route::delete('/compare/{listing}', [ComparisonController::class, 'destroy'])->name('comparison.destroy');

Route::view('/privacy', 'privacy')->name('privacy');

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth', 'role:tenant', 'verified'])->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{listing}', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{listing}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
});

Route::middleware(['auth', 'role:tenant', 'verified', 'throttle:tenant-contact'])->group(function () {
    Route::post('/rooms/{listing:slug}/inquiries', [TenantInquiryController::class, 'store'])
        ->name('tenant.inquiries.store');
    Route::post('/rooms/{listing:slug}/visit-requests', [TenantVisitRequestController::class, 'store'])
        ->name('tenant.visit-requests.store');
});

Route::middleware(['auth', 'role:landlord', 'verified'])->prefix('landlord')->name('landlord.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/inquiries', [EngagementController::class, 'index'])->name('inquiries.index');
    Route::patch('/inquiries/{inquiry}', [EngagementController::class, 'updateInquiry'])->name('inquiries.update');
    Route::patch('/visit-requests/{visitRequest}', [EngagementController::class, 'updateVisitRequest'])->name('visit-requests.update');
    Route::resource('listings', LandlordListingController::class)->except(['show']);
    Route::resource('listings.rooms', LandlordRoomController::class)
        ->except(['index', 'show'])
        ->scoped();
    Route::delete('listings/{listing}/photos/{photo}', [LandlordPhotoController::class, 'destroy'])
        ->scopeBindings()
        ->name('listings.photos.destroy');
});

Route::middleware(['auth', 'role:admin', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', RoleDashboardController::class)->name('dashboard');
    Route::get('/listings/pending', [ListingApprovalController::class, 'index'])->name('listings.index');
    Route::post('/listings/{listing}/approve', [ListingApprovalController::class, 'approve'])->name('listings.approve');
    Route::post('/listings/{listing}/reject', [ListingApprovalController::class, 'reject'])->name('listings.reject');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role.update');
    Route::post('/users/{user}/verify-landlord', [AdminUserController::class, 'verifyLandlord'])->name('users.verify');
    Route::delete('/users/{user}/verify-landlord', [AdminUserController::class, 'unverifyLandlord'])->name('users.unverify');
    Route::resource('reference-points', ReferencePointController::class)->except(['show']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
