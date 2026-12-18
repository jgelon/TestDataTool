<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Import objects from a CSV file') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Step 2 of 3: link the columns of :file to the properties of :type.', ['file' => $import->original_name, 'type' => $dataType->display_name]) }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                {{ trans_choice('{1} The file has :count row with data.|[0,*] The file has :count rows with data.', $import->total_rows) }}
                {{ __('Choose for every column which property it fills, or leave it out. One column must hold the name of the object.') }}
            </p>

            @if ($errors->has('mapping'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($errors->get('mapping') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('dataobjects.import.mapping.save', $import) }}" class="flex flex-col gap-6">
                @csrf

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Column in the file') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Examples') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Fills') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($columns as $column)
                                    @php($chosen = old('mapping.'.$column['index'], $suggestions[$column['index']] ?? ''))
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            <span class="font-medium">{{ $column['name'] ?? __('Column :number', ['number' => $column['index'] + 1]) }}</span>
                                            @if ($column['name'] !== null)
                                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Column :number', ['number' => $column['index'] + 1]) }}</span>
                                            @endif
                                        </td>
                                        <td class="max-w-xs px-6 py-4 font-mono text-xs text-gray-600 dark:text-gray-300">
                                            @forelse ($column['examples'] as $example)
                                                <span class="block truncate">{{ $example }}</span>
                                            @empty
                                                <span class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                            @endforelse
                                        </td>
                                        <td class="px-6 py-4">
                                            <label class="sr-only" for="mapping-{{ $column['index'] }}">{{ __('Fills') }}</label>
                                            <select id="mapping-{{ $column['index'] }}" name="mapping[{{ $column['index'] }}]"
                                                class="block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                                <option value="">{{ __('Do not import this column') }}</option>
                                                <option value="display_name" @selected($chosen === 'display_name')>{{ __('Name of the object') }}</option>
                                                @foreach ($dataType->properties as $property)
                                                    <option value="property:{{ $property->name }}" @selected($chosen === 'property:'.$property->name)>
                                                        {{ $property->display_name }} ({{ $property->name }}){{ $property->required ? ' *' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <p class="text-sm text-gray-500 dark:text-gray-400">* {{ __('Required property') }}</p>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('dataobjects.import.create', ['data_type' => $dataType->id]) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Choose another file') }}
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                        {{ __('Start the import') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
