<?php

namespace App\Actions\Tokens;

use App\Actions\Audit\RecordAudit;
use App\Enums\TokenScope;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class CreatePersonalAccessToken
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Creates a token for the user. Only a hash is stored, so the plain-text
     * token in the result is the only time it can be shown.
     */
    public function handle(User $user, string $name, TokenScope $scope, CarbonInterface $expiresAt): NewPersonalAccessToken
    {
        $plainText = PersonalAccessToken::PREFIX.Str::random(40);

        $token = $user->apiTokens()->make([
            'name' => $name,
            'scope' => $scope,
            'expires_at' => $expiresAt,
        ]);
        $token->forceFill(['token_hash' => PersonalAccessToken::hash($plainText)])->save();

        $this->recordAudit->handle('token.created', $user, [
            'token' => $name,
            'scope' => $scope->value,
            'expires' => $expiresAt->toDateString(),
        ]);

        return new NewPersonalAccessToken($token, $plainText);
    }
}
