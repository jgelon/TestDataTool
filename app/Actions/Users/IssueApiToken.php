<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Str;

class IssueApiToken
{
    /**
     * Issues a new API token for the user, replacing any previous one.
     *
     * Only a hash is stored, so the returned plain-text token is the only
     * time it can be shown.
     */
    public function handle(User $user): string
    {
        $token = Str::random(40);

        $user->forceFill(['api_token' => self::hash($token)])->save();

        return $token;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
