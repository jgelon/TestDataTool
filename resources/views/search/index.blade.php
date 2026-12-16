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
                    class="flex flex-col gap-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    @if ($dataTypes->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ __('Create a data type before searching for objects.') }}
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
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                <option value="">{{ __('Choose a data type') }}</option>
                                @foreach ($dataTypes as $dataType)
                                    <option value="{{ $dataType->id }}">{{ $dataType->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="inline-flex w-fit items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                            {{ __('Continue') }}
                        </button>
                    @endif
                </form>
            @else
                <form method="GET" action="{{ route('search.results') }}"
                    class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <input type="hidden" name="data_type" value="{{ $selectedDataType->id }}">

                    <div class="flex flex-col gap-3 border-b border-gray-200 pb-5 dark:border-gray-700 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">
                                {{ __('Data type') }}
                            </p>
                            <h3 class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $selectedDataType->display_name }}
                            </h3>
                        </div>
                        <a href="{{ route('search.index') }}"
                            class="text-sm font-medium text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                            {{ __('Choose another data type') }}
                        </a>
                    </div>

                    <div>
                        <label for="q" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Search value') }}
                        </label>
                        <input id="q" name="q" type="search" value="{{ $term }}" maxlength="255" autofocus
                            placeholder="{{ __('Search the name and values of every searchable property') }}"
                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        @error('q')
                            <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset class="flex flex-col gap-4">
                        <legend class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('Filters') }}
                        </legend>

                        @if ($filterProperties->isEmpty())
                            <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600 dark:bg-gray-900/50 dark:text-gray-300">
                                {{ __('This data type has no searchable properties to filter on.') }}
                            </p>
                        @else
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Pick one or more values per property. An object matches when it has any of the values chosen for a property, and matches every property that has a filter.') }}
                            </p>

                            <div class="grid gap-5 md:grid-cols-2">
                                @foreach ($filterProperties as $property)
                                    @if ($property->usesRangeFilter())
                                        @php
                                            $rangeType = $property->filterInputType();
                                            $rangeFrom = data_get($ranges, $property->name.'.from');
                                            $rangeTo = data_get($ranges, $property->name.'.to');
                                        @endphp
                                        <fieldset>
                                            <legend class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                                {{ $property->display_name }}
                                            </legend>
                                            <div class="mt-2 grid grid-cols-2 gap-3">
                                                <div>
                                                    <label for="range-{{ $property->name }}-from" class="block text-xs text-gray-500 dark:text-gray-400">{{ __('From') }}</label>
                                                    <input id="range-{{ $property->name }}-from" type="{{ $rangeType }}"
                                                        name="ranges[{{ $property->name }}][from]"
                                                        value="{{ is_string($rangeFrom) ? $rangeFrom : '' }}"
                                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                                </div>
                                                <div>
                                                    <label for="range-{{ $property->name }}-to" class="block text-xs text-gray-500 dark:text-gray-400">{{ __('To') }}</label>
                                                    <input id="range-{{ $property->name }}-to" type="{{ $rangeType }}"
                                                        name="ranges[{{ $property->name }}][to]"
                                                        value="{{ is_string($rangeTo) ? $rangeTo : '' }}"
                                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                                </div>
                                            </div>
                                            @error('ranges.'.$property->name.'.to')
                                                <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                                            @enderror
                                        </fieldset>
                                        @continue
                                    @endif

                                    @php
                                        $selectedValues = collect($filters[$property->name] ?? [])
                                            ->filter(fn ($value) => is_string($value) && $value !== '')
                                            ->map(fn ($value) => ['value' => $value, 'label' => $property->filterLabel($value)])
                                            ->values();
                                        $config = [
                                            'name' => $property->name,
                                            'inputType' => $property->filterInputType(),
                                            'options' => $property->filterOptions(),
                                            'selected' => $selectedValues,
                                            'maxValues' => \App\Http\Requests\SearchRequest::MAX_VALUES_PER_FILTER,
                                            'removeLabel' => __('Remove'),
                                        ];
                                        $suggestsValues = $property->suggestsStoredValues();

                                        if ($suggestsValues) {
                                            $config['suggestUrl'] = route('search.suggestions');
                                            $config['suggestParams'] = ['data_type' => $selectedDataType->id, 'property' => $property->name];
                                        }

                                        $hasOptions = $config['options'] !== null || $suggestsValues;
                                    @endphp

                                    <div x-data="searchFilter(@js($config))" @click.outside="open = false" class="relative">
                                        <label :for="inputId" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {{ $property->display_name }}
                                        </label>

                                        <div
                                            class="mt-2 flex min-h-[2.5rem] flex-wrap items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2 py-1.5 shadow-xs focus-within:border-blue-600 focus-within:ring-1 focus-within:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                            <template x-for="(item, index) in selected" :key="item.value">
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-blue-100 py-0.5 pl-2.5 pr-1 text-sm text-blue-900 dark:bg-blue-900/50 dark:text-blue-100">
                                                    <span x-text="item.label"></span>
                                                    <button type="button" @click="remove(index)"
                                                        :aria-label="removeLabel + ' ' + item.label"
                                                        class="flex h-5 w-5 items-center justify-center rounded-full text-blue-700 hover:bg-blue-200 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-200 dark:hover:bg-blue-800">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </span>
                                            </template>

                                            <input :id="inputId" x-ref="field" x-model="query" :type="inputType"
                                                @if ($property->filterInputType() === 'number') step="any" @endif
                                                @if ($hasOptions)
                                                    role="combobox" aria-autocomplete="list"
                                                    :aria-expanded="open && suggestions.length > 0 ? 'true' : 'false'"
                                                    :aria-controls="inputId + '-options'"
                                                    placeholder="{{ $suggestsValues ? __('Type a value or start typing to see matches') : __('Type to find an option') }}"
                                                    @if ($suggestsValues) @blur="commit()" @endif
                                                @else
                                                    placeholder="{{ __('Type a value and press Enter') }}"
                                                    @blur="commit()"
                                                    @if (in_array($property->filterInputType(), ['date', 'datetime-local'], true)) @change="commit()" @endif
                                                @endif
                                                @focus="open = true"
                                                @input="onInput()"
                                                @keydown.enter.prevent="onEnter()"
                                                @keydown.arrow-down.prevent="onArrow(1)"
                                                @keydown.arrow-up.prevent="onArrow(-1)"
                                                @keydown.escape="open = false"
                                                @keydown.backspace="onBackspace()"
                                                autocomplete="off"
                                                class="min-w-[8rem] flex-1 border-0 bg-transparent p-0 py-1 text-sm text-gray-900 placeholder-gray-400 focus:ring-0 dark:text-white dark:placeholder-gray-500">
                                            @if ($suggestsValues)
                                                <button type="button" @click="populate(); $refs.field.focus()"
                                                    :disabled="loading"
                                                    title="{{ __('Show existing values') }}"
                                                    aria-label="{{ __('Show existing values') }}"
                                                    class="ml-auto flex h-6 w-6 items-center justify-center rounded-sm text-gray-500 hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-400 dark:hover:bg-gray-800">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                                                </button>
                                            @endif
                                        </div>

                                        <template x-for="item in selected" :key="'hidden-' + item.value">
                                            <input type="hidden" name="filters[{{ $property->name }}][]" :value="item.value">
                                        </template>

                                        @if ($hasOptions)
                                            <ul x-show="open && suggestions.length > 0" x-cloak role="listbox"
                                                :id="inputId + '-options'"
                                                class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-600 dark:bg-gray-800">
                                                <template x-for="(option, index) in suggestions" :key="option.value">
                                                    <li role="option" :aria-selected="index === active ? 'true' : 'false'"
                                                        @mousedown.prevent="select(option)" @mouseenter="active = index"
                                                        x-text="option.label"
                                                        :class="index === active ? 'bg-blue-50 text-blue-900 dark:bg-gray-700 dark:text-white' : 'text-gray-700 dark:text-gray-200'"
                                                        class="cursor-pointer px-3 py-2 text-sm"></li>
                                                </template>
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>

                    <div class="flex items-start gap-3">
                        <input type="hidden" name="include_claimed" value="0">
                        <input id="include_claimed" name="include_claimed" type="checkbox" value="1" @checked($includeClaimed)
                            class="mt-1 rounded border-gray-300 text-blue-700 shadow-xs focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                        <label for="include_claimed" class="text-sm text-gray-700 dark:text-gray-300">
                            <span class="font-medium">{{ __('Include claimed objects') }}</span>
                            <span class="block text-gray-500 dark:text-gray-400">{{ __('Objects that somebody claimed are left out of the results unless you switch this on.') }}</span>
                        </label>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end dark:border-gray-700">
                        <a href="{{ route('search.index', ['data_type' => $selectedDataType->id]) }}"
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            {{ __('Clear') }}
                        </a>
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                            {{ __('Search') }}
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
