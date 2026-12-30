<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['landlord', 'admin'], true);
    }

    public function view(User $user, Listing $listing): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'landlord' && $listing->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'landlord';
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->role === 'landlord' && $listing->user_id === $user->id;
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }
}
