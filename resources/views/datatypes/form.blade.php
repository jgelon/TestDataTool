<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ $dataType ? __('Edit data type') : __('Create data type') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ $dataType ? __('Update the record type and its properties.') : __('Define a reusable record type and the properties available on each record.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('datatypes.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to data types') }}
            </a>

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

            <form method="POST"
                action="{{ $dataType ? route('datatypes.update', ['datatype' => $dataType]) : route('datatypes.store') }}"
                x-data="propertyEditor({{ \Illuminate\Support\Js::from($initialProperties) }})"
                class="flex flex-col gap-6">
                @csrf
                @if ($dataType)
                    @method('PUT')
                @endif

                <section
                    class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">
                                {{ __('Step 1') }}
                            </p>
                            <h3 class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">
                                {{ __('Data type details') }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Choose a clear name that will help your team identify this record type.') }}
                            </p>
                        </div>
                        <div class="flex flex-col gap-2 sm:items-end">
                            <input type="hidden" name="is_active" value="0">
                            <label for="is_active" class="inline-flex cursor-pointer items-center gap-3">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ __('Active') }}
                                </span>
                                <input id="is_active" name="is_active" type="checkbox" value="1" role="switch"
                                    aria-describedby="is_active-hint"
                                    {{ old('is_active', $dataType?->is_active ?? true) ? 'checked' : '' }}
                                    class="peer sr-only">
                                <span aria-hidden="true"
                                    class="relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:bg-blue-700 peer-checked:after:translate-x-5 peer-focus-visible:outline-hidden peer-focus-visible:ring-2 peer-focus-visible:ring-blue-600 peer-focus-visible:ring-offset-2 dark:bg-gray-600 dark:peer-focus-visible:ring-offset-gray-800">
                                </span>
                            </label>
                            <p id="is_active-hint" class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Turn off to mark this data type as inactive.') }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Internal identifier') }}
                            </label>
                            <input id="name" name="name" type="text" value="{{ old('name', $dataType?->name) }}"
                                placeholder="customer_account" maxlength="255" required
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                aria-describedby="name-hint">
                            <p id="name-hint" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Use letters, numbers, dashes, or underscores.') }}
                            </p>
                        </div>

                        <div>
                            <label for="display_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Display name') }}
                            </label>
                            <input id="display_name" name="display_name" type="text"
                                value="{{ old('display_name', $dataType?->display_name) }}"
                                placeholder="{{ __('Customer account') }}" maxlength="255" required
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Description') }}
                                <span class="font-normal text-gray-500 dark:text-gray-400">({{ __('optional') }})</span>
                            </label>
                            <textarea id="description" name="description" rows="3" maxlength="2000"
                                placeholder="{{ __('Describe what this data type is used for.') }}"
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">{{ old('description', $dataType?->description) }}</textarea>
                        </div>
                    </div>
                </section>

                <section
                    class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">
                                {{ __('Step 2') }}
                            </p>
                            <h3 class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">
                                {{ __('Properties') }}
                                <span class="ml-1 text-sm font-normal text-gray-500 dark:text-gray-400"
                                    x-text="`(${properties.length})`"></span>
                            </h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Add the fields each record should contain. Their order here determines their order on each record.') }}
                            </p>
                        </div>

                        <button type="button" @click="addProperty"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                            <span aria-hidden="true" class="text-lg leading-none">+</span>
                            {{ __('Add property') }}
                        </button>
                    </div>

                    <div class="flex flex-col gap-5">
                        <template x-for="(property, index) in properties" :key="property.key">
                            <article
                                class="rounded-xl border border-gray-200 bg-gray-50/70 p-5 dark:border-gray-700 dark:bg-gray-900/50 sm:p-6">
                                <template x-if="property.id">
                                    <input type="hidden" :name="`properties[${index}][id]`" :value="property.id">
                                </template>
                                <div class="mb-5 flex items-center justify-between gap-4">
                                    <h4 class="font-semibold text-gray-900 dark:text-white">
                                        {{ __('Property') }}
                                        <span x-text="index + 1"></span>
                                    </h4>
                                    <button type="button" @click="removeProperty(index)"
                                        :disabled="properties.length <= 1"
                                        :aria-label="`Remove property ${index + 1}`"
                                        class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-red-300 dark:hover:bg-red-950/40">
                                        {{ __('Remove') }}
                                    </button>
                                </div>

                                <div class="grid gap-5 md:grid-cols-2">
                                    <div>
                                        <label :for="`property-${property.key}-name`"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {{ __('Internal identifier') }}
                                        </label>
                                        <input :id="`property-${property.key}-name`"
                                            :name="`properties[${index}][name]`" x-model="property.name" type="text"
                                            placeholder="account_status" maxlength="255" required
                                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    </div>

                                    <div>
                                        <label :for="`property-${property.key}-display-name`"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {{ __('Display name') }}
                                        </label>
                                        <input :id="`property-${property.key}-display-name`"
                                            :name="`properties[${index}][display_name]`" x-model="property.display_name"
                                            type="text" placeholder="{{ __('Account status') }}" maxlength="255" required
                                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    </div>

                                    <div>
                                        <label :for="`property-${property.key}-storage-type`"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {{ __('Data format') }}
                                        </label>
                                        <select :id="`property-${property.key}-storage-type`"
                                            :name="`properties[${index}][storage_type]`" x-model="property.storage_type"
                                            required
                                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                            @foreach ($storageTypes as $storageType)
                                                <option value="{{ $storageType->value }}">{{ $storageType->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label :for="`property-${property.key}-control-type`"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {{ __('Input control') }}
                                        </label>
                                        <select :id="`property-${property.key}-control-type`"
                                            :name="`properties[${index}][control_type]`" x-model="property.control_type"
                                            required
                                            class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                            @foreach ($controlTypes as $controlType)
                                                <option value="{{ $controlType->value }}">
                                                    {{ ucfirst(str_replace('_', ' ', $controlType->value)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ([
                                        'required' => __('Required field'),
                                        'searchable' => __('Include in search'),
                                        'show_in_results' => __('Show in search results'),
                                        'sortable' => __('Allow sorting'),
                                        'unique_value' => __('Unique value'),
                                        'masked' => __('Mask value in results'),
                                    ] as $flag => $label)
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{-- An unchecked box is not submitted at all, so send "0" first: otherwise switching a flag off is never stored. --}}
                                            <input type="hidden" :name="`properties[${index}][{{ $flag }}]`" value="0">
                                            <input type="checkbox" :name="`properties[${index}][{{ $flag }}]`"
                                                value="1" :checked="property.{{ $flag }}"
                                                @change="property.{{ $flag }} = $event.target.checked"
                                                class="h-4 w-4 rounded-sm border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <div x-cloak x-show="['dropdown', 'radio'].includes(property.control_type)" x-transition
                                    class="mt-5">
                                    <label :for="`property-${property.key}-options`"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ __('Options') }}
                                    </label>
                                    <textarea :id="`property-${property.key}-options`"
                                        :name="`properties[${index}][options]`" x-model="property.options" rows="3"
                                        placeholder="active&#10;pending&#10;closed"
                                        class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"></textarea>
                                    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                        {{ __('Enter one option per line, or separate options with commas.') }}
                                    </p>
                                </div>
                            </article>
                        </template>
                    </div>
                </section>

                <div
                    class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('datatypes.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-900">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                        {{ $dataType ? __('Save changes') : __('Create data type') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
