<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('role.update') && $role->name !== 'Super-Admin';
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('role.delete') && $role->name !== 'Super-Admin';
    }
}
