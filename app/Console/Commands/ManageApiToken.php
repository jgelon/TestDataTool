<?php

namespace App\Console\Commands;

use App\Actions\Users\IssueApiToken;
use App\Actions\Users\RevokeApiToken;
use App\Models\User;
use Illuminate\Console\Command;

class ManageApiToken extends Command
{
    protected $signature = 'api:token
        {email : The email address of the user}
        {--revoke : Revoke the user\'s token instead of issuing a new one}';

    protected $description = 'Issue or revoke the API token of a user';

    public function handle(IssueApiToken $issueApiToken, RevokeApiToken $revokeApiToken): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user found with that email address.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $revokeApiToken->handle($user);
            $this->info("The API token of {$user->email} has been revoked.");

            return self::SUCCESS;
        }

        $token = $issueApiToken->handle($user);

        $this->info("New API token for {$user->email} (any previous token no longer works):");
        $this->line($token);
        $this->comment('Store it now, it cannot be shown again. Send it as: Authorization: Bearer <token>');

        return self::SUCCESS;
    }
}
