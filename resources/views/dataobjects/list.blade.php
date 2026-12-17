<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Objects in :type', ['type' => $selectedDataType->display_name]) }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Showing the objects saved for this data type.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('dataobject.create')
                    <a href="{{ route('dataobjects.import.create', ['data_type' => $selectedDataType->id]) }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Import from CSV') }}
                    </a>
                @endcan
                <a href="{{ route('dataobjects.create', ['data_type' => $selectedDataType->id]) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    {{ __('Add object to :type', ['type' => $selectedDataType->display_name]) }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dataobjects.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to type overview') }}
            </a>

            <section aria-labelledby="objects-heading" class="flex flex-col gap-4">
                @if ($dataObjects->isEmpty())
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ __('This data type does not have any objects yet.') }}
                    </div>
                @else
                    <div
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-900/50">
                                    <tr>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            {{ __('Object') }}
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
                                    @foreach ($dataObjects as $dataObject)
                                        <tr>
                                            <td
                                                class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $dataObject->display_name }}
                                            </td>
                                            <td
                                                class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                                {{ $dataObject->created_at->format('M j, Y') }}
                                            </td>
                                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                                <div class="flex justify-end gap-4">
                                                    
                                                    @can('dataobject.read')
                                                        <a href="{{ route('dataobjects.show', $dataObject) }}"
                                                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                            {{ __('View details') }}
                                                        </a>
                                                    @endcan

                                                    @can('dataobject.update')
                                                        <a href="{{ route('dataobjects.edit', $dataObject) }}"
                                                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                            {{ __('Edit') }}
                                                        </a>
                                                    @endcan
                                                </div>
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
        </div>
    </div>
</x-app-layout>
