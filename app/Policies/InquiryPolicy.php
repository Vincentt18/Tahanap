<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    /**
     * Only the tenant who asked and the listing's current landlord can read or reply.
     */
    public function participate(User $user, Inquiry $inquiry): bool
    {
        return $inquiry->user_id === $user->id
            || ($user->role === 'landlord' && $inquiry->listing->user_id === $user->id);
    }
}
