<?php

namespace App\Actions\Users;

use App\Models\User;

class RevokeApiToken
{
    public function handle(User $user): void
    {
        $user->forceFill(['api_token' => null])->save();
    }
}
