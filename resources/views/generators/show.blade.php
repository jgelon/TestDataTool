<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ $generator->name() }}
            </h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Generate a new value and keep it in your personal history.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ __('Generate a new value') }}
                        </h2>
                    </div>

                    @can('generators.create')
                        <form method="POST" action="{{ route('generators.generate', ['generator' => $generator->key()]) }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                            @csrf
                            @foreach ($settings as $key => $setting)
                                <div class="w-full sm:w-64">
                                    <label for="generator-setting-{{ $key }}" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ $setting['label'] }}
                                    </label>
                                    <select id="generator-setting-{{ $key }}"
                                            name="settings[{{ $key }}]"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-xs focus:border-blue-500 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                        @foreach ($setting['options'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('settings.'.$key, $setting['default']) === $value)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('settings.'.$key)
                                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                                {{ __('Generate') }}
                            </button>
                        </form>
                    @endcan
                </div>
            </section>

            @if ($history !== null)
                @include('generators.partials.history', ['history' => $history])
            @endif
        </div>
    </div>
</x-app-layout>
