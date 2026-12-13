<?php

namespace App\Actions\Tokens;

use App\Actions\Audit\RecordAudit;
use App\Models\PersonalAccessToken;
use App\Models\User;

class RevokePersonalAccessToken
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function handle(PersonalAccessToken $token): void
    {
        $this->recordAudit->handle('token.revoked', $token->user, ['token' => $token->name]);

        $token->delete();
    }

    /**
     * Revokes every token of the user, returning how many there were.
     */
    public function revokeAll(User $user): int
    {
        $count = $user->apiTokens()->delete();

        if ($count > 0) {
            $this->recordAudit->handle('token.revoked', $user, ['tokens' => $count]);
        }

        return $count;
    }
}
