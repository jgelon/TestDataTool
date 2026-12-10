<?php

namespace App\Actions\Oidc;

use Spatie\Permission\Models\Role;

class MapGroupsToRoles
{
    /**
     * Translate the groups reported by the identity provider into names of existing roles.
     *
     * A group counts when it starts with OIDC_GROUP_PREFIX; the remainder is matched with
     * the role names, ignoring case and punctuation (TDT_Super-Admin -> Super-Admin).
     * Groups given as an LDAP distinguished name (CN=TDT_Admin,OU=...) are reduced to
     * their common name first. Roles are never created from groups.
     *
     * @param  array<int, mixed>  $groups
     * @return list<string>
     */
    public function handle(array $groups): array
    {
        $prefix = (string) config('oidc.group_prefix');

        $rolesByKey = Role::query()
            ->where('guard_name', config('auth.defaults.guard'))
            ->pluck('name')
            ->mapWithKeys(fn (string $name): array => [$this->normalize($name) => $name]);

        $roles = [];

        foreach ($groups as $group) {
            if (! is_string($group)) {
                continue;
            }

            $name = $this->commonName(trim($group));

            if ($prefix !== '') {
                if (! str_starts_with(strtolower($name), strtolower($prefix))) {
                    continue;
                }

                $name = substr($name, strlen($prefix));
            }

            $role = $rolesByKey->get($this->normalize($name));

            if ($role !== null) {
                $roles[$role] = $role;
            }
        }

        return array_values($roles);
    }

    private function commonName(string $group): string
    {
        return preg_match('/^cn=([^,]+)/i', $group, $matches) === 1 ? trim($matches[1]) : $group;
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($value)) ?? '';
    }
}
