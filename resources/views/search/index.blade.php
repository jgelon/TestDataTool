<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Search Data') }}
        </h2>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <div role="alert"
                    class="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <h3 class="font-semibold">{{ __('Please review the following fields:') }}</h3>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! $selectedDataType)
                <form method="GET" action="{{ route('search.index') }}"
                    class="flex flex-col gap-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    @if ($dataTypes->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ __('Create a data type before adding an object.') }}
                            <a href="{{ route('datatypes.create') }}"
                                class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                {{ __('Create a data type') }}
                            </a>
                        </p>
                    @else
                        <div>
                            <label for="data_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Data type') }}
                            </label>
                            <select id="data_type" name="data_type" required
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                <option value="">{{ __('Choose a data type') }}</option>
                                @foreach ($dataTypes as $dataType)
                                    <option value="{{ $dataType->id }}">{{ $dataType->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="inline-flex w-fit items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                            {{ __('Continue') }}
                        </button>
                    @endif
                </form>
            @else
                <form method="POST"
                    action="{{ route('search.find') }}"
                    class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    @csrf
                    <input type="hidden" name="data_type_id" value="{{ $selectedDataType->id }}">

                    <div class="border-b border-gray-200 pb-5 dark:border-gray-700">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">
                            {{ __('Data type') }}
                        </p>
                        <h3 class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $selectedDataType->display_name }}
                        </h3>
                    </div>

                    @if ($selectedDataType->properties->isEmpty())
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-300">
                            {{ __('This data type has no properties.') }}
                        </p>
                    @else
                        <div class="flex flex-col gap-5">
                            @foreach ($selectedDataType->properties as $property)
                                @php
                                    $fieldName = 'data.'.$property->name;
                                    $fieldId = 'data-'.$property->name;
                                    $fieldValue = old($fieldName, data_get($dataObject?->data, $property->name));
                                @endphp
                                <div>
                                    <label for="{{ $fieldId }}"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ $property->display_name }}
                                        <span class="font-normal text-gray-500 dark:text-gray-400">({{ __('optional') }})</span>
                                    </label>

                                    @switch($property->control_type->value)
                                        @case('textarea')
                                            <textarea id="{{ $fieldId }}" name="{{ $fieldName }}" rows="4"
                                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">{{ $fieldValue }}</textarea>
                                        @break

                                        @case('dropdown')
                                            <select id="{{ $fieldId }}" name="{{ $fieldName }}"
                                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                                <option value="">{{ __('Choose an option') }}</option>
                                                @foreach ($property->options ?? [] as $option)
                                                    <option value="{{ $option }}" @selected((string) $fieldValue === (string) $option)>
                                                        {{ $option }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @break

                                        @case('radio')
                                            <div class="mt-2 flex flex-col gap-2">
                                                @foreach ($property->options ?? [] as $option)
                                                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                                        <input type="radio" name="{{ $fieldName }}" value="{{ $option }}"
                                                            @checked((string) $fieldValue === (string) $option)
                                                            class="border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                                        <span>{{ $option }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @break

                                        @case('checkbox')
                                            <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                                <input type="hidden" name="{{ $fieldName }}" value="0">
                                                <input id="{{ $fieldId }}" type="checkbox" name="{{ $fieldName }}" value="1"
                                                    @checked((bool) $fieldValue)
                                                    class="h-4 w-4 rounded border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                                <span>{{ __('Yes') }}</span>
                                            </label>
                                        @break

                                        @default
                                            <input id="{{ $fieldId }}" name="{{ $fieldName }}"
                                                type="{{ match ($property->control_type->value) {
                                                    'number' => 'number',
                                                    'date' => 'date',
                                                    'datetime' => 'datetime-local',
                                                    default => 'text',
                                                } }}"
                                                @if ($property->control_type->value === 'number' && $property->storage_type->value === 'decimal') step="any" @endif
                                                value="{{ $fieldValue }}"
                                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    @endswitch

                                    @error($fieldName)
                                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end dark:border-gray-700">
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                            {{ __('Search') }}
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
