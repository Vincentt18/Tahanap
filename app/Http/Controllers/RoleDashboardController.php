<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $roleTitle = match ($user->role) {
            'tenant' => 'Tenant account',
            'landlord' => 'Landlord account',
            'admin' => 'Admin account',
            default => abort(403),
        };
        $tenantInquiries = $user->role === 'tenant'
            ? $user->inquiries()
                ->with(['listing:id,user_id,title,slug,status,paused_at', 'listing.landlord:id,suspended_at', 'room:id,name'])
                ->withCount('replies')
                ->latest()
                ->limit(8)
                ->get()
            : collect();
        $tenantVisitRequests = $user->role === 'tenant'
            ? $user->visitRequests()
                ->with(['listing:id,user_id,title,slug,status,paused_at', 'listing.landlord:id,suspended_at', 'room:id,name'])
                ->latest('requested_at')
                ->limit(8)
                ->get()
            : collect();

        return view('dashboard', [
            'user' => $user,
            'roleTitle' => $roleTitle,
            'tenantInquiries' => $tenantInquiries,
            'tenantVisitRequests' => $tenantVisitRequests,
        ]);
    }
}
