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
                @include('search.partials.form', ['refine' => false])
            @endif
        </div>
    </div>
</x-app-layout>
