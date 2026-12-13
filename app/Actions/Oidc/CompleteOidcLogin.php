<?php

namespace App\Actions\Oidc;

use App\Actions\Audit\RecordAudit;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Spatie\Permission\Models\Role;

class CompleteOidcLogin
{
    public function __construct(
        private readonly MapGroupsToRoles $mapGroupsToRoles,
        private readonly RecordAudit $recordAudit,
    ) {}

    /**
     * Bring the local account and its roles in line with the identity the provider vouched for.
     *
     * @throws OidcLoginException
     */
    public function handle(AbstractUser $identity): User
    {
        $claims = (array) $identity->getRaw();

        $roles = $this->rolesFor($claims);

        if ($roles === [] && config('oidc.require_role')) {
            throw new OidcLoginException(__('Your account has no access to this application. Ask an administrator to add you to a group.'));
        }

        return DB::transaction(function () use ($identity, $claims, $roles): User {
            $user = $this->resolveUser($identity, $claims);
            $before = $user->roles()->pluck('name')->all();
            $user->syncRoles($roles);

            $this->recordRoleChange($user, $before, $roles);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return list<string>
     */
    private function rolesFor(array $claims): array
    {
        $roles = $this->mapGroupsToRoles->handle(Arr::wrap($claims[config('oidc.groups_claim')] ?? []));

        $defaultRole = config('oidc.default_role');

        if ($roles === [] && filled($defaultRole)) {
            $roles = Role::query()
                ->where('guard_name', config('auth.defaults.guard'))
                ->where('name', $defaultRole)
                ->pluck('name')
                ->all();
        }

        return $roles;
    }

    /**
     * @param  array<string, mixed>  $claims
     *
     * @throws OidcLoginException
     */
    private function resolveUser(AbstractUser $identity, array $claims): User
    {
        $subject = (string) $identity->getId();
        $email = strtolower(trim((string) $identity->getEmail()));
        $name = trim((string) ($identity->getName() ?? $claims['preferred_username'] ?? $email));

        if ($subject === '') {
            throw new OidcLoginException(__('The identity provider returned an invalid sign-in.'));
        }

        if ($email === '') {
            throw new OidcLoginException(__('The identity provider did not share an email address.'));
        }

        $user = User::query()->where('oidc_subject', $subject)->first();

        if ($user === null) {
            $user = $this->userToLink($email);
        }

        if ($user === null) {
            if (! config('oidc.auto_create_users')) {
                throw new OidcLoginException(__('No account exists for you in this application.'));
            }

            $user = (new User)->forceFill([
                'password' => Str::random(64),
                'email_verified_at' => now(),
            ]);
        }

        $emailTaken = $user->exists
            && User::query()->where('email', $email)->whereKeyNot($user->getKey())->exists();

        if ($emailTaken) {
            throw new OidcLoginException(__('Another account already uses your email address.'));
        }

        $created = ! $user->exists;

        $user->forceFill([
            'oidc_subject' => $subject,
            'name' => $name !== '' ? $name : $email,
            'email' => $email,
        ])->save();

        if ($created) {
            $this->recordAudit->handle('user.created', $user, ['via' => 'single sign-on']);
        }

        return $user;
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    private function recordRoleChange(User $user, array $before, array $after): void
    {
        $added = array_values(array_diff($after, $before));
        $removed = array_values(array_diff($before, $after));

        if ($added !== [] || $removed !== []) {
            $this->recordAudit->handle('user.roles_changed', $user, [
                'added' => $added,
                'removed' => $removed,
                'via' => 'single sign-on',
            ]);
        }
    }

    /**
     * An existing local account the first sign-in may take over, when linking by email is allowed.
     *
     * @throws OidcLoginException
     */
    private function userToLink(string $email): ?User
    {
        $existing = User::query()->where('email', $email)->first();

        if ($existing === null) {
            return null;
        }

        if (! config('oidc.link_by_email') || $existing->oidc_subject !== null) {
            throw new OidcLoginException(__('Another account already uses your email address.'));
        }

        return $existing;
    }
}
