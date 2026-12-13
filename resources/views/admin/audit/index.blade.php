<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Audit log') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Who did what, and when. Lines can not be changed or removed here.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div role="alert"
                     class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('audit.index') }}"
                  class="flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @if ($filteredUser)
                    <input type="hidden" name="user" value="{{ $filteredUser->id }}">
                @endif

                <div>
                    <label for="group" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Type') }}</label>
                    <select id="group" name="group"
                            class="mt-1 block rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="">{{ __('Everything') }}</option>
                        @foreach ($groups as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['group'] ?? null) === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="from" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('From') }}</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"
                           class="mt-1 block rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                </div>

                <div>
                    <label for="to" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Until') }}</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"
                           class="mt-1 block rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                    {{ __('Filter') }}
                </button>

                @if ($filters !== [])
                    <a href="{{ route('audit.index') }}"
                       class="text-sm font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                        {{ __('Clear filters') }}
                    </a>
                @endif
            </form>

            @if ($filteredUser)
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ __('Showing what :name did and what was done to this account.', ['name' => $filteredUser->name]) }}
                </p>
            @endif

            @include('admin.audit.entries', ['entries' => $entries])

            {{ $entries->links() }}
        </div>
    </div>
</x-app-layout>
