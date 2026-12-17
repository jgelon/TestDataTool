<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Data Objects') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Browse data types, see how many objects each contains, or add a new object.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('dataobject.create')
                    <a href="{{ route('dataobjects.import.create') }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Import from CSV') }}
                    </a>
                @endcan
                <a href="{{ route('dataobjects.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    {{ __('Add data object') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <section aria-labelledby="data-types-heading" class="flex flex-col gap-4">
                <div>
                    <h3 id="data-types-heading" class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ __('Data types') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Choose a type to view its objects or add another.') }}
                    </p>
                </div>

                @if ($dataTypes->isEmpty())
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ __('No data types have been created yet.') }}
                        <a href="{{ route('datatypes.create') }}"
                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                            {{ __('Create a data type') }}
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($dataTypes as $dataType)
                            <article
                                class="flex flex-col justify-between gap-5 rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                                <div>
                                    <div class="flex flex-col gap-2 sm:items-end">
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
                                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white">
                                        {{ $dataType->display_name }}
                                    </h4>
                                    @if ($dataType->description)
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $dataType->description }}
                                        </p>
                                    @endif
                                    <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-200">
                                        {{ trans_choice(':count object|:count objects', $dataType->objects_count, ['count' => $dataType->objects_count]) }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @can('dataobject.read')
                                        <a href="{{ route('dataobjects.list', ['data_type' => $dataType->id]) }}"
                                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                                            {{ __('View objects') }}
                                        </a>
                                    @endcan
                                    @can('dataobject.create')
                                        <a href="{{ route('dataobjects.import.create', ['data_type' => $dataType->id]) }}"
                                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                                            {{ __('Import') }}
                                        </a>
                                        <a href="{{ route('dataobjects.create', ['data_type' => $dataType->id]) }}"
                                            class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                                            {{ __('Add object') }}
                                        </a>
                                    @endcan
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
