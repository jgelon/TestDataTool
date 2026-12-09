<?php

namespace App\Actions\Tokens;

use App\Models\PersonalAccessToken;
use App\Models\User;

class RevokePersonalAccessToken
{
    public function handle(PersonalAccessToken $token): void
    {
        $token->delete();
    }

    /**
     * Revokes every token of the user, returning how many there were.
     */
    public function revokeAll(User $user): int
    {
        return $user->apiTokens()->delete();
    }
}
