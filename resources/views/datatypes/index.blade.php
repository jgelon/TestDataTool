<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Data Types') }}
        </h2>
    </x-slot>

    <!-- IF ADMIN add a button to create a new data type -->
    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">

            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div class="max-w-xl">
                    <a href="{{ route('datatypes.create') }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Create Data Type') }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($dataTypes as $dataType)
                    <div id="data-type-{{ $dataType->id }}"
                        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                                    Data type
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
                        <div class="mt-5 flex justify-end">
                            <a href="{{ route('datatypes.edit', ['datatype' => $dataType]) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                                {{ __('Edit') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
