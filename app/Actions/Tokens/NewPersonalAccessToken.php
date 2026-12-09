<?php

namespace App\Actions\Tokens;

use App\Models\PersonalAccessToken;

/**
 * A freshly created token together with its plain-text value, which exists
 * nowhere else and can never be retrieved again.
 */
final class NewPersonalAccessToken
{
    public function __construct(
        public readonly PersonalAccessToken $token,
        public readonly string $plainText,
    ) {}
}
