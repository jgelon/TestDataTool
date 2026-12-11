<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ $role ? __('Edit role') : __('Create a role') }}
                @if ($role)
                    : {{ $role->name }}
                @endif
            </h2>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('roles.index') }}"
               class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to roles') }}
            </a>

            @if ($errors->any())
                <div role="alert"
                     class="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <h3 class="font-semibold">{{ __('Please review the following fields:') }}</h3>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $actions = [
                    'read' => __('Read'),
                    'update' => __('Update'),
                    'create' => __('Create'),
                    'delete' => __('Delete'),
                ];
                $permissionMatrix = [];
                $otherPermissions = [];
                $selectedPermissions = (array) old(
                    'permissions',
                    $role ? $role->permissions->pluck('name')->all() : [],
                );

                foreach ($permissions as $permission) {
                    $permissionParts = explode('.', $permission->name);
                    $action = array_pop($permissionParts);
                    $resource = implode('.', $permissionParts);

                    if ($resource !== '' && array_key_exists($action, $actions)) {
                        $permissionMatrix[$resource][$action] = $permission;
                        continue;
                    }

                    $otherPermissions[] = $permission;
                }

                ksort($permissionMatrix);
            @endphp

            <form method="POST"
                  action="{{ $role ? route('roles.update', $role) : route('roles.store') }}"
                  class="flex flex-col gap-6"
                  data-role-form>
                @csrf
                @if ($role)
                    @method('PUT')
                @endif

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ __('Role details') }}
                    </h3>
                    <div class="mt-5">
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Role name') }}
                        </label>
                        <input id="name" name="name" type="text" value="{{ old('name', $role?->name) }}" maxlength="255"
                               required
                               class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <div class="mb-5">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ __('Permissions') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Select the permissions assigned to this role.') }}
                        </p>
                    </div>

                    @if (count($permissionMatrix) > 0)
                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-900/50">
                                    <tr>
                                        <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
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
                                    @foreach ($permissionMatrix as $resource => $resourcePermissions)
                                        <tr data-permission-row>
                                            <th scope="row" class="whitespace-nowrap px-5 py-4 text-left text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $resource }}
                                            </th>
                                            @foreach ($actions as $action => $label)
                                                <td class="px-4 py-4 text-center">
                                                    @if (isset($resourcePermissions[$action]))
                                                        @php($permission = $resourcePermissions[$action])
                                                        <input id="permission-{{ $permission->id }}"
                                                               name="permissions[]"
                                                               type="checkbox"
                                                               value="{{ $permission->name }}"
                                                               data-permission-action="{{ $action }}"
                                                               aria-label="{{ __('Grant :permission', ['permission' => $permission->name]) }}"
                                                               @checked(in_array($permission->name, $selectedPermissions, true))
                                                               class="h-4 w-4 rounded-sm border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                                    @else
                                                        <span aria-hidden="true" class="text-gray-400 dark:text-gray-500">&mdash;</span>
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
                        <div class="{{ count($permissionMatrix) > 0 ? 'mt-6' : '' }}">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                                {{ __('Other permissions') }}
                            </h4>
                            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach ($otherPermissions as $permission)
                                    <li>
                                        <label for="permission-{{ $permission->id }}"
                                               class="inline-flex cursor-pointer items-center gap-3 text-sm text-gray-700 dark:text-gray-200">
                                            <input id="permission-{{ $permission->id }}" name="permissions[]"
                                                   type="checkbox" value="{{ $permission->name }}"
                                                   @checked(in_array($permission->name, $selectedPermissions, true))
                                                   class="h-4 w-4 rounded-sm border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                            {{ $permission->name }}
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($permissions->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ __('No permissions are available.') }}
                        </p>
                    @endif
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <a href="{{ route('roles.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                        {{ $role ? __('Save changes') : __('Create role') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-role-form]');
            if (!form) return;

            form.querySelectorAll('[data-permission-row]').forEach(row => {
                const viewCheckbox = row.querySelector('[data-permission-action="view"]');
                if (!viewCheckbox) return;

                const dependentCheckboxes = Array.from(row.querySelectorAll(
                    '[data-permission-action="create"], ' +
                    '[data-permission-action="update"], ' +
                    '[data-permission-action="delete"]'
                ));

                const isRequired = () => dependentCheckboxes.some(checkbox => checkbox.checked);

                function updateViewPermission() {
                    const required = isRequired();
                    if (required) viewCheckbox.checked = true;

                    // Keep the checkbox enabled so its value is submitted with the form.
                    viewCheckbox.setAttribute('aria-disabled', String(required));
                    viewCheckbox.classList.toggle('opacity-50', required);
                    viewCheckbox.classList.toggle('cursor-not-allowed', required);
                }

                dependentCheckboxes.forEach(checkbox => {
                    checkbox.addEventListener('change', updateViewPermission);
                });

                // A read-only checkbox remains focusable and participates in form submission.
                // Prevent both mouse and keyboard attempts to uncheck it while required.
                viewCheckbox.addEventListener('click', event => {
                    if (isRequired()) event.preventDefault();
                });

                // Also ensure the dependency holds immediately before submission.
                form.addEventListener('submit', updateViewPermission);
                updateViewPermission();
            });
        });
    </script>
</x-app-layout>
