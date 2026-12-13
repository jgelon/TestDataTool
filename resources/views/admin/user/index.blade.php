<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Users') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Showing the user accounts available in this application.') }}
                </p>
            </div>
            @if (config('auth.user_source') === 'local')
            @can('user.create')
                <a href="{{ route('users.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    {{ __('Create a user') }}
                </a>
            @endcan
            @endif
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            @if (config('auth.user_source') !== 'local')
                <p class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                    {{ __('Accounts are managed by your identity provider, so they cannot be created or edited here. Removing an account here does not remove it from the identity provider: the person gets a new account at the next sign-in as long as they belong to a group that gives a role.') }}
                </p>
            @endif

            <section aria-label="{{ __('Users') }}" class="flex flex-col gap-4">
                <div
                    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Name') }}
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Email') }}
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Roles') }}
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Last login') }}
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Created') }}
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($users as $user)
                                    <tr x-data="">
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $user->name }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $user->email }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            <div class="flex flex-wrap gap-2">
                                                @forelse ($user->roles->sortBy('name') as $role)
                                                    <span
                                                        class="rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                                        {{ $role->name }}
                                                    </span>
                                                @empty
                                                    <span class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $user->last_login_at?->format('M j, Y H:i') ?? __('Never') }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $user->created_at->format('M j, Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex justify-end gap-4">
                                                @can('user.read')
                                                    <a href="{{ route('users.show', $user) }}"
                                                        class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                        {{ __('View details') }}
                                                    </a>
                                                @endcan

                                                @can('update', $user)
                                                    <a href="{{ route('users.edit', $user) }}"
                                                        class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                        {{ __('Edit') }}
                                                    </a>
                                                @endcan

                                                @can('delete', $user)
                                                    <button type="button"
                                                        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion-{{ $user->id }}')"
                                                        class="font-semibold text-red-700 hover:text-red-900 dark:text-red-300 dark:hover:text-red-200">
                                                        {{ __('Delete') }}
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @foreach ($users as $user)
                    @can('delete', $user)
                        <x-modal name="confirm-user-deletion-{{ $user->id }}" :show="false" focusable>
                            <form method="POST" action="{{ route('users.destroy', $user) }}" class="p-6">
                                @csrf
                                @method('DELETE')

                                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ __('Delete :name?', ['name' => $user->name]) }}
                                </h2>
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ __('This permanently deletes the user account and its API tokens. Data created by this user is kept. This action cannot be undone.') }}
                                </p>

                                <div class="mt-6 flex justify-end gap-3">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        {{ __('Cancel') }}
                                    </x-secondary-button>
                                    <x-danger-button>
                                        {{ __('Delete user') }}
                                    </x-danger-button>
                                </div>
                            </form>
                        </x-modal>
                    @endcan
                @endforeach

                {{ $users->links() }}
            </section>
        </div>
    </div>
</x-app-layout>
