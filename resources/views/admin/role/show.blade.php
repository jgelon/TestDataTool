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
                $rolePermissions = app(\App\Support\RolePermissions::class);
                $names = $role->permissions->pluck('name');
                $groups = $rolePermissions->groups($names);
                $definitions = $rolePermissions->definitions();
                $label = fn (string $name): string => __($definitions[$name]['label']);
                $highlights = collect(config('role_permissions.highlights'));
                $can = $highlights->intersect($names)->map($label);
                $cannot = $highlights->diff($names)->map($label);
            @endphp

            @if ($names->isEmpty())
                <div class="rounded-2xl border border-gray-200 bg-white px-6 py-8 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('This role has no permissions.') }}
                </div>
            @else
                <dl class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-green-700 dark:text-green-400">{{ __('Can') }}</dt>
                        <dd class="mt-1 text-gray-700 dark:text-gray-200">{{ $can->implode(' · ') ?: __('Nothing') }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('Cannot') }}</dt>
                        <dd class="mt-1 text-gray-700 dark:text-gray-200">{{ $cannot->implode(' · ') ?: __('Nothing') }}</dd>
                    </div>
                </dl>

                @foreach ($groups as $group)
                    <section class="rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="border-b border-gray-200 px-6 py-3 text-sm font-semibold text-gray-900 dark:border-gray-700 dark:text-white">{{ __($group['label']) }}</h3>
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($group['permissions'] as $name => $definition)
                                <li class="flex items-start gap-3 px-6 py-3 text-sm">
                                    <span aria-hidden="true" class="font-semibold text-green-700 dark:text-green-400">&#10003;</span>
                                    <span>
                                        <span class="font-medium text-gray-900 dark:text-white">{{ __($definition['label']) }}</span>
                                        @if ($definition['sensitive'] ?? false)
                                            <span class="ml-2 rounded-sm bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-200">{{ __('Sensitive') }}</span>
                                        @endif
                                        @if ($definition['description'] !== '')
                                            <span class="mt-0.5 block text-gray-600 dark:text-gray-400">{{ __($definition['description']) }}</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @endif

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Created :date', ['date' => $role->created_at->format('M j, Y')]) }}
            </p>
        </div>
    </div>
</x-app-layout>
