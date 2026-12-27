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
                $rolePermissions = app(\App\Support\RolePermissions::class);
                $ids = $permissions->pluck('id', 'name');
                $available = $permissions->pluck('name');
                $groups = $rolePermissions->groups($available);
                $definitions = $rolePermissions->definitions();
                $selected = (array) old('permissions', $role ? $role->permissions->pluck('name')->all() : []);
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

                    @if ($permissions->isNotEmpty())
                        <div class="mb-5">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Start from') }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach (config('role_permissions.presets') as $preset)
                                    <button type="button"
                                            data-preset="{{ json_encode($preset['permissions'] === '*' ? $available->values() : $preset['permissions']) }}"
                                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700">
                                        {{ __($preset['label']) }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('A preset replaces the current selection. You can still change it before saving.') }}
                            </p>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3">
                        @foreach ($groups as $group)
                            @php($granted = count(array_intersect(array_keys($group['permissions']), $selected)))
                            <details class="rounded-xl border border-gray-200 dark:border-gray-700" data-permission-group @if ($granted > 0 || $loop->first) open @endif>
                                <summary class="flex cursor-pointer items-center justify-between gap-3 rounded-xl px-4 py-3 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ __($group['label']) }}</span>
                                    <span class="whitespace-nowrap text-sm text-gray-500 dark:text-gray-400" data-group-count="{{ __(':count of :total') }}">
                                        {{ __(':count of :total', ['count' => $granted, 'total' => count($group['permissions'])]) }}
                                    </span>
                                </summary>
                                <ul class="divide-y divide-gray-200 border-t border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                                    @foreach ($group['permissions'] as $name => $definition)
                                        @php($id = 'permission-'.$ids[$name])
                                        <li>
                                            <label for="{{ $id }}" class="flex cursor-pointer items-start gap-3 px-4 py-3">
                                                <input id="{{ $id }}" name="permissions[]" type="checkbox" value="{{ $name }}"
                                                       data-requires="{{ implode(' ', $definition['requires'] ?? []) }}"
                                                       @checked(in_array($name, $selected, true))
                                                       class="mt-0.5 h-5 w-5 shrink-0 rounded-sm border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                                <span class="min-w-0 text-sm">
                                                    <span class="font-medium text-gray-900 dark:text-white">{{ __($definition['label']) }}</span>
                                                    @if ($definition['sensitive'] ?? false)
                                                        <span class="ml-2 rounded-sm bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-200">{{ __('Sensitive') }}</span>
                                                    @endif
                                                    @if ($definition['description'] !== '')
                                                        <span class="mt-0.5 block text-gray-600 dark:text-gray-400">{{ __($definition['description']) }}</span>
                                                    @endif
                                                    @if (isset($definition['hint']))
                                                        <span class="mt-0.5 block text-gray-600 dark:text-gray-400">{{ __($definition['hint']) }}</span>
                                                    @endif
                                                    @if (! empty($definition['requires']))
                                                        <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ __('Needs: :permissions', ['permissions' => collect($definition['requires'])->map(fn (string $required): string => __($definitions[$required]['label']))->implode(', ')]) }}</span>
                                                    @endif
                                                    <span class="mt-0.5 block break-all font-mono text-xs text-gray-400 dark:text-gray-500">{{ $name }}</span>
                                                </span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                    </div>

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

            const boxes = Array.from(form.querySelectorAll('input[name="permissions[]"]'));
            const byName = new Map(boxes.map(box => [box.value, box]));
            const requiresOf = box => box.dataset.requires.split(' ').filter(Boolean);
            const isRequired = box => boxes.some(other => other.checked && requiresOf(other).includes(box.value));

            const tickRequired = box => requiresOf(box).forEach(name => {
                const required = byName.get(name);
                if (required && !required.checked) {
                    required.checked = true;
                    tickRequired(required);
                }
            });

            function refresh() {
                boxes.filter(box => box.checked).forEach(tickRequired);

                // Locked rather than disabled, so the value is still submitted with the form.
                boxes.forEach(box => {
                    const locked = isRequired(box);
                    box.setAttribute('aria-disabled', String(locked));
                    box.classList.toggle('opacity-50', locked);
                    box.classList.toggle('cursor-not-allowed', locked);
                });

                form.querySelectorAll('[data-permission-group]').forEach(group => {
                    const inGroup = Array.from(group.querySelectorAll('input[name="permissions[]"]'));
                    const counter = group.querySelector('[data-group-count]');
                    counter.textContent = counter.dataset.groupCount
                        .replace(':count', inGroup.filter(box => box.checked).length)
                        .replace(':total', inGroup.length);
                });
            }

            boxes.forEach(box => {
                box.addEventListener('click', event => {
                    if (isRequired(box)) event.preventDefault();
                });
                box.addEventListener('change', refresh);
            });

            form.querySelectorAll('[data-preset]').forEach(button => {
                button.addEventListener('click', () => {
                    const names = JSON.parse(button.dataset.preset);
                    boxes.forEach(box => { box.checked = names.includes(box.value); });
                    refresh();
                });
            });

            refresh();
        });
    </script>
</x-app-layout>
