<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ $role->name }}
                </h2>
            </div>
            @can('update', $role)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('roles.edit', $role) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Edit role') }}
                    </a>
                </div>
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('roles.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to overview') }}
            </a>

            @php
                $actions = [
                    'view' => __('View'),
                    'update' => __('Update'),
                    'create' => __('Create'),
                    'delete' => __('Delete'),
                ];
                $permissionMatrix = [];
                $otherPermissions = [];

                foreach ($role->permissions as $permission) {
                    $permissionParts = explode('.', $permission->name);
                    $action = array_pop($permissionParts);
                    $resource = implode('.', $permissionParts);

                    if ($resource !== '' && array_key_exists($action, $actions)) {
                        $permissionMatrix[$resource][$action] = true;
                        continue;
                    }

                    $otherPermissions[] = $permission->name;
                }

                ksort($permissionMatrix);
                sort($otherPermissions);
            @endphp

            @if (count($permissionMatrix) > 0)
                <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                    {{ __('Permission') }}
                                </th>
                                @foreach ($actions as $label)
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        {{ $label }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($permissionMatrix as $resource => $permissions)
                                <tr>
                                    <th scope="row" class="whitespace-nowrap px-6 py-4 text-left text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $resource }}
                                    </th>
                                    @foreach ($actions as $action => $label)
                                        <td class="px-4 py-4 text-center text-sm">
                                            @if (isset($permissions[$action]))
                                                <span role="img" aria-label="{{ __('Allowed') }}" class="font-semibold text-green-700 dark:text-green-400">&#10003;</span>
                                            @else
                                                <span role="img" aria-label="{{ __('Not allowed') }}" class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if (count($otherPermissions) > 0)
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ __('Other permissions') }}
                    </h3>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($otherPermissions as $permission)
                            <li class="rounded-lg bg-gray-100 px-3 py-1.5 text-sm text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                {{ $permission }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (count($permissionMatrix) === 0 && count($otherPermissions) === 0)
                <div class="rounded-2xl border border-gray-200 bg-white px-6 py-8 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('This role has no permissions.') }}
                </div>
            @endif

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Created :date', ['date' => $role->created_at->format('M j, Y')]) }}
            </p>
        </div>
    </div>
</x-app-layout>
