<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Accounts can only be edited here while they are managed by this application;
     * with an identity provider they are changed there.
     */
    public function update(User $user, User $target): bool
    {
        return config('auth.user_source') === 'local'
            && $user->can('user.update')
            && $this->mayManage($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->can('user.delete')
            && ! $user->is($target)
            && $this->mayManage($user, $target);
    }

    /**
     * Only a Super-Admin may manage the account of another Super-Admin, and nobody else may
     * manage an account that can do more than they can: resetting its password would hand
     * them those permissions.
     */
    private function mayManage(User $user, User $target): bool
    {
        if ($user->hasRole('Super-Admin') || $user->is($target)) {
            return true;
        }

        return ! $target->hasRole('Super-Admin')
            && $target->getAllPermissions()->pluck('name')->diff($user->getAllPermissions()->pluck('name'))->isEmpty();
    }
}
