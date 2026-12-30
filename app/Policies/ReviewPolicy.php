<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * Only the landlord of the reviewed listing can answer.
     */
    public function reply(User $user, Review $review): bool
    {
        return $user->can('update', $review->listing);
    }

    public function removeReply(User $user, Review $review): bool
    {
        return $user->role === 'admin' || $this->reply($user, $review);
    }
}
