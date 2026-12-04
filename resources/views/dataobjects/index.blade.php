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
            <a href="{{ route('dataobjects.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                {{ __('Add data object') }}
            </a>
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
                    <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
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
                                class="flex flex-col justify-between gap-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <div>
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
                                    <a href="{{ route('dataobjects.index', ['data_type' => $dataType->id]) }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                                        {{ __('View objects') }}
                                    </a>
                                    <a href="{{ route('dataobjects.create', ['data_type' => $dataType->id]) }}"
                                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                                        {{ __('Add object') }}
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            @if ($selectedDataType)
                <section aria-labelledby="objects-heading" class="flex flex-col gap-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 id="objects-heading" class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ __('Objects in :type', ['type' => $selectedDataType->display_name]) }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Showing the objects saved for this data type.') }}
                            </p>
                        </div>
                        <a href="{{ route('dataobjects.create', ['data_type' => $selectedDataType->id]) }}"
                            class="inline-flex w-fit items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                            {{ __('Add object to :type', ['type' => $selectedDataType->display_name]) }}
                        </a>
                    </div>

                    @if ($dataObjects->isEmpty())
                        <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            {{ __('This data type does not have any objects yet.') }}
                        </div>
                    @else
                        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                                        <tr>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                {{ __('Object') }}
                                            </th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                {{ __('Created') }}
                                            </th>
                                            <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                                <span class="sr-only">{{ __('Actions') }}</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach ($dataObjects as $dataObject)
                                            <tr>
                                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                                    {{ $dataObject->display_name }}
                                                </td>
                                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                                    {{ $dataObject->created_at->format('M j, Y') }}
                                                </td>
                                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                                    <a href="{{ route('dataobjects.show', $dataObject) }}"
                                                        class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                        {{ __('View details') }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{ $dataObjects->links() }}
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
