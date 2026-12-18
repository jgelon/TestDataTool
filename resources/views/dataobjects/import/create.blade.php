<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Import objects from a CSV file') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Step 1 of 3: choose the data type and the file.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dataobjects.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to type overview') }}
            </a>

            <form method="POST" action="{{ route('dataobjects.import.store') }}" enctype="multipart/form-data"
                class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                @csrf

                <div>
                    <label for="data_type_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Data type') }}</label>
                    <select id="data_type_id" name="data_type_id" required
                        class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="">{{ __('Choose a data type') }}</option>
                        @foreach ($dataTypes as $dataType)
                            <option value="{{ $dataType->id }}" @selected((string) old('data_type_id', $selectedDataType) === (string) $dataType->id)>{{ $dataType->display_name }}</option>
                        @endforeach
                    </select>
                    @error('data_type_id')
                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('CSV file') }}</label>
                    <input id="file" name="file" type="file" accept=".csv,.tsv,.txt,text/csv" required
                        class="mt-2 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-900 file:me-4 file:border-0 file:bg-gray-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:file:bg-gray-700 dark:file:text-gray-100">
                    <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Comma, semicolon or tab separated, up to :size MB and :rows rows.', ['size' => round($maxFileKb / 1024, 1), 'rows' => number_format($maxRows)]) }}
                    </p>
                    @error('file')
                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-start gap-3">
                    <input type="hidden" name="has_header" value="0">
                    <input id="has_header" name="has_header" type="checkbox" value="1" @checked(old('has_header', '1') === '1')
                        class="mt-1 rounded border-gray-300 text-blue-700 shadow-xs focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                    <label for="has_header" class="text-sm text-gray-700 dark:text-gray-300">
                        <span class="font-medium">{{ __('The first row contains column names') }}</span>
                        <span class="block text-gray-500 dark:text-gray-400">{{ __('The first row is then not imported as an object, and the names help to link the columns.') }}</span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-gray-200 pt-5 dark:border-gray-700">
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                        {{ __('Upload and continue') }}
                    </button>
                </div>
            </form>

            @if ($recent->isNotEmpty())
                <section aria-labelledby="recent-heading" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <h3 id="recent-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Your recent imports') }}</h3>
                    <ul class="mt-3 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        @foreach ($recent as $item)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span class="text-gray-900 dark:text-white">{{ $item->original_name }} <span class="text-gray-500 dark:text-gray-400">({{ $item->dataType->display_name }})</span></span>
                                <span class="flex items-center gap-3">
                                    @include('admin.imports._badge', ['health' => $item->health()])
                                    <a href="{{ route('dataobjects.import.show', $item) }}" class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ $item->isCompleted() ? __('View details') : __('Open') }}</a>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
