<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Generators') }}
            </h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Choose a generator to create a sample value. Generated values are saved to your own history.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <section aria-labelledby="available-generators-heading">
                <h2 id="available-generators-heading" class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ __('Available generators') }}
                </h2>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($generators as $generator)
                        <article class="flex flex-col justify-between gap-5 rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $generator->name() }}
                            </h3>
                            <a href="{{ route('generators.show', ['generator' => $generator->key()]) }}"
                               class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                                {{ __('Open generator') }}
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
