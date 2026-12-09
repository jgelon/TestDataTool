<?php

namespace App\Console\Commands;

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Actions\Tokens\RevokePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Console\Command;

class ManageApiToken extends Command
{
    protected $signature = 'api:token
        {email : The email address of the user}
        {--name=Command line token : The name of the new token}
        {--scope=write : What the token may do: read or write}
        {--days=90 : How many days the token stays valid (1-365)}
        {--revoke : Revoke all tokens of the user instead of creating one}';

    protected $description = 'Create a personal access token for a user, or revoke all their tokens';

    public function handle(CreatePersonalAccessToken $createToken, RevokePersonalAccessToken $revokeToken): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user found with that email address.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $count = $revokeToken->revokeAll($user);
            $this->info("Revoked {$count} API token(s) of {$user->email}.");

            return self::SUCCESS;
        }

        $scope = TokenScope::tryFrom((string) $this->option('scope'));
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]);
        $name = trim((string) $this->option('name'));

        if ($scope === null || $days === false || $name === '' || mb_strlen($name) > 100) {
            $this->error('Use --scope=read|write, --days=1-365 and a --name of at most 100 characters.');

            return self::FAILURE;
        }

        if ($user->apiTokens()->active()->count() >= PersonalAccessToken::MAX_ACTIVE_PER_USER) {
            $this->error('This user has reached the maximum number of active tokens.');

            return self::FAILURE;
        }

        $new = $createToken->handle($user, $name, $scope, now()->addDays($days));

        $this->info("New {$scope->value} token for {$user->email}, valid until {$new->token->expires_at->toDateString()}:");
        $this->line($new->plainText);
        $this->comment('Store it now, it cannot be shown again. Send it as: Authorization: Bearer <token>');

        return self::SUCCESS;
    }
}
