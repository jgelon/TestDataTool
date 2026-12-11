<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Roles') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Showing the roles available for this application.') }}
                </p>
            </div>
            @can('role.create')
                <a href="{{ route('roles.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    {{ __('Create a role') }}
                </a>                    
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <section aria-labelledby="objects-heading" class="flex flex-col gap-4">
                <div
                    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('Role') }}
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
                                @foreach ($roles as $role)
                                    <tr x-data="">
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $role->name }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $role->created_at->format('M j, Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex justify-end gap-4">
                                                
                                                @can('role.read')
                                                    <a href="{{ route('roles.show', $role) }}"
                                                        class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                        {{ __('View details') }}
                                                    </a>
                                                @endcan

                                                @can('update', $role)
                                                    <a href="{{ route('roles.edit', $role) }}"
                                                        class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                        {{ __('Edit') }}
                                                    </a>
                                                @endcan

                                                @can('delete', $role)
                                                    <button type="button"
                                                        x-on:click.prevent="$dispatch('open-modal', 'confirm-role-deletion-{{ $role->id }}')"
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

                @foreach ($roles as $role)
                    @can('delete', $role)
                        <x-modal name="confirm-role-deletion-{{ $role->id }}" :show="false" focusable>
                            <form method="POST" action="{{ route('roles.destroy', $role) }}" class="p-6">
                                @csrf
                                @method('DELETE')

                                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ __('Delete :name?', ['name' => $role->name]) }}
                                </h2>
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ __('This permanently deletes the role and removes it from all assigned users. This action cannot be undone.') }}
                                </p>

                                <div class="mt-6 flex justify-end gap-3">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        {{ __('Cancel') }}
                                    </x-secondary-button>
                                    <x-danger-button>
                                        {{ __('Delete role') }}
                                    </x-danger-button>
                                </div>
                            </form>
                        </x-modal>
                    @endcan
                @endforeach

                {{ $roles->links() }}
            </section>
        </div>
    </div>
</x-app-layout>
