<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ $user->name }}
                </h2>
            </div>
            @can('update', $user)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('users.edit', $user) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Edit user') }}
                    </a>
                </div>
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('users.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to overview') }}
            </a>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ __('User details') }}
                </h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Name') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Email') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Email verified') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ $user->email_verified_at ? $user->email_verified_at->format('M j, Y') : __('Not verified') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Last login') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ $user->last_login_at?->format('M j, Y H:i') ?? __('Never') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Signs in with') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ $user->oidc_subject ? __('Identity provider') : __('Local password') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Created') }}
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                            {{ $user->created_at->format('M j, Y') }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ __('Roles') }}
                </h3>
                @if ($user->roles->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($user->roles->sortBy('name') as $role)
                            <li class="rounded-lg bg-gray-100 px-3 py-1.5 text-sm text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                @can('role.read')
                                    <a href="{{ route('roles.show', $role) }}" class="hover:underline">{{ $role->name }}</a>
                                @else
                                    {{ $role->name }}
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                        {{ __('This user has no roles.') }}
                    </p>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ __('Effective permissions') }}
                </h3>
                @if ($permissions->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($permissions as $permission)
                            <li class="rounded-lg bg-gray-100 px-3 py-1.5 text-sm text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                {{ $permission }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                        {{ __('This user has no permissions.') }}
                    </p>
                @endif
            </div>

            @if ($activity !== null)
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('Recent activity') }}
                        </h3>
                        <a href="{{ route('audit.index', ['user' => $user->id]) }}"
                           class="text-sm font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                            {{ __('View all') }}
                        </a>
                    </div>
                    @include('admin.audit.entries', ['entries' => $activity])
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
