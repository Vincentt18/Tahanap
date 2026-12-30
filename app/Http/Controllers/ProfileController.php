<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\LandlordVerification;
use App\Services\ListingPhotoStorage;
use App\Services\VisitCancellation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($request->user()->wasChanged('email')) {
            $request->user()->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request, ListingPhotoStorage $photoStorage, VisitCancellation $visitCancellation): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $listingIds = $user->listings()->pluck('id');

        DB::transaction(function () use ($user, $visitCancellation): void {
            if ($user->isLastAdmin()) {
                throw ValidationException::withMessages([
                    'password' => __('You are the only admin. Make someone else an admin before deleting your account.'),
                ])->errorBag('userDeletion');
            }

            Auth::logout();
            $visitCancellation->cancelForUser($user);
            $user->notifications()->delete();
            $user->delete();
        });
        Storage::disk(LandlordVerification::DISK)->deleteDirectory(LandlordVerification::directoryFor($user->getKey()));
        $listingIds->each(fn (int $listingId) => $photoStorage->deleteAllFor($listingId));

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
