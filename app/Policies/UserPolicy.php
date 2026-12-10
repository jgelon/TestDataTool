<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $user, User $target): bool
    {
        return $user->can('user.update') && $this->mayManage($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->can('user.delete')
            && ! $user->is($target)
            && $this->mayManage($user, $target);
    }

    /**
     * Only a Super-Admin may manage the account of another Super-Admin.
     */
    private function mayManage(User $user, User $target): bool
    {
        return ! $target->hasRole('Super-Admin') || $user->hasRole('Super-Admin');
    }
}
