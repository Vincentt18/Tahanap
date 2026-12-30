<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLandlordVerificationRequest;
use App\Models\LandlordVerification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class VerificationController extends Controller
{
    public function show(Request $request): View
    {
        return view('landlord.verification', [
            'user' => $request->user(),
            'latestVerification' => $request->user()->verifications()->latest('id')->first(),
            'canSubmit' => $this->canSubmit($request->user()),
        ]);
    }

    public function store(StoreLandlordVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canSubmit($user), 409, __('You already sent a document or your account is already verified.'));

        $path = $request->file('document')->store(
            LandlordVerification::directoryFor($user->getKey()),
            LandlordVerification::DISK,
        );

        if (! is_string($path)) {
            throw new RuntimeException('A verification document could not be stored.');
        }

        $user->verifications()->create([
            'document_type' => $request->validated('document_type'),
            'document_path' => $path,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('landlord.verification.show')
            ->with('status', 'Document sent. We will email you after an admin checks it.');
    }

    /**
     * Landlords verified before documents were required may still add one.
     */
    private function canSubmit(User $user): bool
    {
        $handledStatuses = $user->isVerifiedLandlord() ? ['pending', 'approved'] : ['pending'];

        return $user->verifications()->whereIn('status', $handledStatuses)->doesntExist();
    }
}
