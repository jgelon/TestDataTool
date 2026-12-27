<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The permissions as config/role_permissions.php presents them: grouped, described and with
 * what they require.
 */
class RolePermissions
{
    /**
     * The given permissions in their groups. Anything the config does not know ends up under "Other",
     * so it can never silently disappear from a role.
     *
     * @param  iterable<string>  $names
     * @return array<string, array{label: string, permissions: array<string, array<string, mixed>>}>
     */
    public function groups(iterable $names): array
    {
        $remaining = Collection::make($names)->flip();
        $groups = [];

        foreach (config('role_permissions.groups') as $key => $group) {
            $permissions = array_filter($group['permissions'], fn (string $name): bool => $remaining->has($name), ARRAY_FILTER_USE_KEY);
            $remaining->forget(array_keys($permissions));

            if ($permissions !== []) {
                $groups[$key] = ['label' => $group['label'], 'permissions' => $permissions];
            }
        }

        if ($remaining->isNotEmpty()) {
            $groups['other'] = [
                'label' => 'Other',
                'permissions' => $remaining->keys()->mapWithKeys(fn (string $name): array => [$name => ['label' => $name, 'description' => '']])->all(),
            ];
        }

        return $groups;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function definitions(): array
    {
        return array_merge(...array_column(config('role_permissions.groups'), 'permissions'));
    }

    /**
     * The permissions plus everything they require.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function withRequired(array $names): array
    {
        $definitions = $this->definitions();

        for ($i = 0; $i < count($names); $i++) {
            foreach ($definitions[$names[$i]]['requires'] ?? [] as $required) {
                if (! in_array($required, $names, true)) {
                    $names[] = $required;
                }
            }
        }

        return array_values(array_unique($names));
    }
}
