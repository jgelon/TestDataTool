<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Data Types') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Manage reusable record types and the properties available on each record.') }}
                </p>
            </div>
            @can('datatype.create')
                <a href="{{ route('datatypes.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                        aria-hidden="true">
                        <path
                            d="M10 4a.75.75 0 0 1 .75.75v4.5h4.5a.75.75 0 0 1 0 1.5h-4.5v4.5a.75.75 0 0 1-1.5 0v-4.5h-4.5a.75.75 0 0 1 0-1.5h4.5v-4.5A.75.75 0 0 1 10 4Z" />
                    </svg>
                    {{ __('Create new data type') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($dataTypes as $dataType)
                    <div id="data-type-{{ $dataType->id }}" x-data=""
                        class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                                    {{ __('Data type') }}
                                </p>
                                <h2 class="mt-2 text-xl font-semibold tracking-tight text-gray-900 dark:text-white">
                                    {{ $dataType->display_name }}</h2>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $dataType->description }}</p>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Properties: {{ $dataType->properties->count() }}</p>
                            </div>
                            @if ($dataType->is_active)
                                <span
                                    class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800 dark:bg-green-900 dark:text-green-300">
                                    {{ __('Active') }}
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 dark:bg-red-900 dark:text-red-300">
                                    {{ __('Inactive') }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-5 flex justify-end gap-2">
                            @can('datatype.update')
                                <a href="{{ route('datatypes.edit', ['datatype' => $dataType]) }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                                    {{ __('Edit') }}
                                </a>
                            @endcan
                            @can('datatype.delete')
                                <button type="button"
                                    x-on:click.prevent="$dispatch('open-modal', 'confirm-data-type-deletion-{{ $dataType->id }}')"
                                    class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-3.5 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 dark:border-red-900 dark:bg-gray-800 dark:text-red-300 dark:hover:bg-red-950/40 dark:focus-visible:ring-offset-gray-800">
                                    {{ __('Delete') }}
                                </button>
                            @endcan
                        </div>

                        <x-modal name="confirm-data-type-deletion-{{ $dataType->id }}" :show="false" focusable>
                            <form method="POST"
                                action="{{ route('datatypes.destroy', ['datatype' => $dataType]) }}" class="p-6">
                                @csrf
                                @method('DELETE')

                                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ __('Delete :name?', ['name' => $dataType->display_name]) }}
                                </h2>
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ __('This permanently deletes the data type, its properties, and all related data objects. This action cannot be undone.') }}
                                </p>

                                <div class="mt-6 flex justify-end gap-3">
                                    <x-secondary-button x-on:click="$dispatch('close')">
                                        {{ __('Cancel') }}
                                    </x-secondary-button>
                                    <x-danger-button>
                                        {{ __('Delete data type') }}
                                    </x-danger-button>
                                </div>
                            </form>
                        </x-modal>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
