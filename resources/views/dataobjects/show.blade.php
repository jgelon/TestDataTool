<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                    {{ $dataObject->dataType->display_name }}
                </p>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ $dataObject->display_name }}
                </h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dataobjects.edit', $dataObject) }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    {{ __('Edit object') }}
                </a>
                <a href="{{ route('dataobjects.create', ['data_type' => $dataObject->data_type_id]) }}"
                    class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                    {{ __('Add another object') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dataobjects.list', ['data_type' => $dataObject->data_type_id]) }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to :type objects', ['type' => $dataObject->dataType->display_name]) }}
            </a>

            <dl class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                @forelse ($dataObject->dataType->properties as $property)
                    @php
                        $value = $dataObject->data[$property->name] ?? null;
                    @endphp
                    <div class="grid gap-1 border-b border-gray-200 px-6 py-4 last:border-b-0 dark:border-gray-700 sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-600 dark:text-gray-300">
                            {{ $property->display_name }}
                        </dt>
                        <dd class="text-sm text-gray-900 dark:text-white sm:col-span-2">
                            @if ($value === null || $value === '')
                                {{ __('Not set') }}
                            @elseif (is_bool($value))
                                {{ $value ? __('Yes') : __('No') }}
                            @elseif (is_array($value))
                                {{ implode(', ', $value) }}
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @empty
                    <div class="px-6 py-8 text-sm text-gray-600 dark:text-gray-300">
                        {{ __('This data type has no properties.') }}
                    </div>
                @endforelse
            </dl>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Created :date', ['date' => $dataObject->created_at->format('M j, Y')]) }}
            </p>
        </div>
    </div>
</x-app-layout>
