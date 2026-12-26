<x-app-layout>
    <x-slot name="header">
        <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(320px,0.9fr)] lg:gap-12">
            <div class="max-w-2xl">
                <a href="{{ route('home') }}" class="mb-6 inline-block" aria-label="{{ config('app.name') }}">
                    <x-application-logo-full class="h-14 w-auto sm:h-16" />
                </a>
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-800 dark:border-blue-900 dark:bg-blue-950/60 dark:text-blue-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    {{ __('A practical workspace for QA teams') }}
                </div>
                <h1 class="mt-5 text-3xl font-semibold leading-tight tracking-tight text-gray-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ __('Test data that helps teams') }}
                    <span class="text-blue-700 dark:text-blue-400">{{ __('ship with confidence.') }}</span>
                </h1>
                <p class="mt-4 max-w-xl text-sm leading-6 text-gray-600 dark:text-gray-300 sm:text-base sm:leading-7">
                    {{ __('Define reusable data models, keep field rules in one place, and build a more consistent foundation for testing your application.') }}
                </p>
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                            {{ __('Open your workspace') }}
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                            </svg>
                        </a>
                    @else
                        @if (config('auth.user_source') === 'local' && config('auth.registration'))
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                            {{ __('Create your account') }}
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                            </svg>
                        </a>
                        @endif
                    @endauth

                    <a href="#how-it-works" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Explore the workflow') }}
                    </a>
                </div>
                <p class="mt-4 text-xs leading-5 text-gray-500 dark:text-gray-400">
                    {{ __('A clear, repeatable way to prepare data for development, quality assurance, and demos.') }}
                </p>
            </div>

            <section aria-label="{{ __('Example data model preview') }}" class="rounded-2xl border border-gray-200 bg-gray-50 p-5 dark:border-gray-700 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13ZM8 8h8M8 12h8M8 16h4" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Example data type') }}</p>
                            <h2 class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ __('Customer profile') }}</h2>
                        </div>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        {{ __('Preview') }}
                    </span>
                </div>

                <div class="mt-5 overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-4 border-b border-gray-200 bg-gray-50 px-4 py-2.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-400">
                        <span>{{ __('Field') }}</span>
                        <span>{{ __('Format') }}</span>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">first_name</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Required') }}</p>
                            </div>
                            <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ __('Text') }}</span>
                        </div>
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">email</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Required · Unique') }}</p>
                            </div>
                            <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ __('Email') }}</span>
                        </div>
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">account_status</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Controlled list of options') }}</p>
                            </div>
                            <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ __('Choice') }}</span>
                        </div>
                    </div>
                </div>

                <p class="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                    {{ __('Example only — customize the fields and rules for your application.') }}
                </p>
            </section>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-10 px-4 sm:px-6 lg:px-8">
            <section id="statistics" aria-labelledby="statistics-heading">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-400">{{ __('Platform snapshot') }}</p>
                        <h2 id="statistics-heading" class="mt-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white">
                            {{ __('Live statistics from your app') }}
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ __('Current totals for data models, fields, and records in this workspace.') }}
                        </p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('Updated on page load') }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Data types') }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($dataTypeCount) }}</p>
                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Reusable structures defined for your test data.') }}</p>
                    </article>
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Field definitions') }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($dataTypePropertyCount) }}</p>
                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Properties and rules across all data types.') }}</p>
                    </article>
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Test records') }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($dataObjectCount) }}</p>
                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Data objects currently stored in the app.') }}</p>
                    </article>
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Available records') }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($availableCount) }}</p>
                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Records nobody has claimed yet.') }}</p>
                    </article>
                </div>
            </section>

            <section id="how-it-works" aria-labelledby="workflow-heading">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-400">{{ __('A straightforward workflow') }}</p>
                    <h2 id="workflow-heading" class="mt-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                        {{ __('From a clear model to useful test data.') }}
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-300">
                        {{ __('Keep your test data structure understandable and repeatable as your application evolves.') }}
                    </p>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-sm font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">01</span>
                        <h3 class="mt-5 text-base font-semibold text-gray-900 dark:text-white">{{ __('Model your data') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ __('Create data types that reflect the records your application needs to handle.') }}
                        </p>
                    </article>
                    <article class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-sm font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">02</span>
                        <h3 class="mt-5 text-base font-semibold text-gray-900 dark:text-white">{{ __('Add or import records') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ __('Create objects by hand, generate values, or import a whole CSV file or API batch.') }}
                        </p>
                    </article>
                    <article class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-sm font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">03</span>
                        <h3 class="mt-5 text-base font-semibold text-gray-900 dark:text-white">{{ __('Search and claim') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ __('Testers find a record, claim it, and nobody else gets the same data until it is released.') }}
                        </p>
                    </article>
                </div>
            </section>

            <section aria-labelledby="get-started-heading" class="flex flex-col gap-6 rounded-2xl bg-slate-950 px-6 py-8 shadow-xs sm:flex-row sm:items-center sm:justify-between sm:px-9 sm:py-10">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-300">{{ __('Get started') }}</p>
                    <h2 id="get-started-heading" class="mt-2 text-2xl font-semibold tracking-tight text-white">
                        {{ __('Give your team a better way to prepare test data.') }}
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-slate-300">
                        {{ __('Create an account and start building reusable data types for your workflow.') }}
                    </p>
                </div>
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-blue-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">
                        {{ __('Go to dashboard') }}
                        <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                        </svg>
                    </a>
                @else
                    @if (config('auth.user_source') === 'local' && config('auth.registration'))
                    <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-blue-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950">
                        {{ __('Register to get started') }}
                        <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                        </svg>
                    </a>
                    @endif
                @endauth
            </section>
        </div>
    </div>
</x-app-layout>
