<?php

namespace App\Policies;

use App\Models\DataObjectClaim;
use App\Models\User;

class DataObjectClaimPolicy
{
    /**
     * Whoever made the claim can release it, and so can administrators with admin.claim.delete.
     */
    public function release(User $user, DataObjectClaim $claim): bool
    {
        return $claim->user_id === $user->id || $user->can('admin.claim.delete');
    }
}
