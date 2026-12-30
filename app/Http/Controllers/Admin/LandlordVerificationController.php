<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\AdminAction;
use App\Models\LandlordVerification;
use App\Notifications\LandlordVerificationReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LandlordVerificationController extends Controller
{
    public function index(): View
    {
        return view('admin.verifications.index', [
            'verifications' => LandlordVerification::query()
                ->where('status', 'pending')
                ->whereHas('landlord', fn ($query) => $query->where('role', 'landlord'))
                ->with('landlord:id,name,email,phone,created_at')
                ->oldest('id')
                ->paginate(10),
        ]);
    }

    public function document(Request $request, LandlordVerification $verification): StreamedResponse
    {
        $disk = Storage::disk(LandlordVerification::DISK);
        $path = $verification->document_path;
        abort_if($path === null || ! $disk->exists($path), 404);

        AdminAction::record($request->user(), 'document_opened', $verification->landlord->historyName());
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->response(
            $path,
            "verification-{$verification->getKey()}.{$extension}",
            ['Cache-Control' => 'private, no-store'],
            $extension === 'pdf' ? 'attachment' : 'inline',
        );
    }

    public function approve(Request $request, LandlordVerification $verification): RedirectResponse
    {
        $this->ensurePending($verification);

        DB::transaction(function () use ($request, $verification): void {
            $verification->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);
            $verification->landlord->update(['landlord_verified_at' => now()]);
            AdminAction::record($request->user(), 'landlord_verified', $verification->landlord->historyName());
            $verification->landlord->notify(new LandlordVerificationReviewed('approved'));
        });

        return redirect()
            ->route('admin.verifications.index')
            ->with('status', 'Landlord verified.');
    }

    public function reject(RejectListingRequest $request, LandlordVerification $verification): RedirectResponse
    {
        $this->ensurePending($verification);

        $path = $verification->document_path;
        $reason = $request->validated('rejection_reason');

        DB::transaction(function () use ($request, $verification, $reason): void {
            $verification->update([
                'status' => 'rejected',
                'document_path' => null,
                'rejection_reason' => $reason,
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);
            AdminAction::record($request->user(), 'verification_rejected', $verification->landlord->historyName(), $reason);
            $verification->landlord->notify(new LandlordVerificationReviewed('rejected', $reason));
        });

        if ($path !== null) {
            Storage::disk(LandlordVerification::DISK)->delete($path);
        }

        return redirect()
            ->route('admin.verifications.index')
            ->with('status', 'Verification rejected and the document was deleted.');
    }

    private function ensurePending(LandlordVerification $verification): void
    {
        abort_unless(
            $verification->status === 'pending' && $verification->landlord->role === 'landlord',
            409,
            __('This verification was already handled.'),
        );
    }
}
