<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-blue-400">
                    Workspace overview
                </p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                    Your testing workspace
                </h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600 dark:text-gray-300">
                    Build dependable test data with reusable models and a workflow your team can trust.
                </p>
            </div>

            <a href="#quick-start"
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                Get started
                <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                </svg>
            </a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <section aria-labelledby="workspace-intro"
                     class="relative isolate overflow-hidden rounded-2xl bg-slate-950 px-6 py-8 shadow-xs sm:px-10 sm:py-10">
                <div aria-hidden="true" class="absolute -right-20 -top-32 -z-10 h-80 w-80 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div aria-hidden="true" class="absolute -bottom-40 right-1/4 -z-10 h-72 w-72 rounded-full bg-cyan-400/10 blur-3xl"></div>

                <div class="grid items-center gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)]">
                    <div class="max-w-2xl">
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-blue-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            Made for reliable testing
                        </div>
                        <h2 id="workspace-intro" class="mt-5 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            Better test data starts with a clear model.
                        </h2>
                        <p class="mt-3 max-w-xl text-sm leading-6 text-slate-300 sm:text-base">
                            Define the data your application needs, then create consistent, realistic records whenever your team needs them.
                        </p>
                        <a href="#quick-start"
                           class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-white transition hover:text-blue-200 focus:outline-hidden focus-visible:rounded-sm focus-visible:ring-2 focus-visible:ring-blue-300">
                            Set up your workspace
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                            </svg>
                        </a>
                    </div>

                    <div aria-label="Example data workflow" class="hidden items-center justify-center gap-3 lg:flex">
                        <div class="w-32 rounded-xl border border-white/10 bg-white/5 p-4">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-400/15 text-blue-200">
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M4 6.5 12 3l8 3.5v11L12 21l-8-3.5v-11ZM4 6.5l8 3.5m0 11V10m8-3.5L12 10" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">Model</p>
                            <p class="mt-1 text-xs text-slate-400">Define your fields</p>
                        </div>
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                        </svg>
                        <div class="w-32 rounded-xl border border-white/10 bg-white/5 p-4">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-400/15 text-cyan-200">
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M12 3v3m0 12v3M5.64 5.64l2.12 2.12m8.48 8.48 2.12 2.12M3 12h3m12 0h3M5.64 18.36l2.12-2.12m8.48-8.48 2.12-2.12M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">Generate</p>
                            <p class="mt-1 text-xs text-slate-400">Create test records</p>
                        </div>
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                        </svg>
                        <div class="w-32 rounded-xl border border-white/10 bg-white/5 p-4">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-400/15 text-emerald-200">
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">Validate</p>
                            <p class="mt-1 text-xs text-slate-400">Test with confidence</p>
                        </div>
                    </div>
                </div>
            </section>

            <section aria-label="Workspace capabilities" class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13ZM8 8h8M8 12h8M8 16h4" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">Reusable data models</h3>
                    <p class="mt-1.5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                        Describe fields, formats, and rules once so your team can use a consistent structure.
                    </p>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-violet-50 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="M12 3v3m0 12v3M5.64 5.64l2.12 2.12m8.48 8.48 2.12 2.12M3 12h3m12 0h3M5.64 18.36l2.12-2.12m8.48-8.48 2.12-2.12M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">Flexible generation</h3>
                    <p class="mt-1.5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                        Create the records you need for development, quality assurance, and demos.
                    </p>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path d="m5 12 4 4L19 6M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">Rules you can trust</h3>
                    <p class="mt-1.5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                        Keep required fields, unique values, and realistic options visible in each model.
                    </p>
                </article>
            </section>

            <section id="quick-start" aria-labelledby="quick-start-heading"
                     class="grid gap-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-400">
                        Quick start
                    </p>
                    <h2 id="quick-start-heading" class="mt-2 text-xl font-semibold tracking-tight text-gray-900 dark:text-white">
                        Set up your first data type
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                        Start with a simple model, then shape it around the data your application expects.
                    </p>

                    <ol class="mt-6 space-y-5">
                        <li class="flex gap-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">01</span>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Choose a name</h3>
                                <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-300">Give your model a clear, familiar name such as Customer.</p>
                            </div>
                        </li>
                        <li class="flex gap-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">02</span>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Add the fields you need</h3>
                                <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-300">Set field types and mark required or unique values.</p>
                            </div>
                        </li>
                        <li class="flex gap-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">03</span>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Generate your test data</h3>
                                <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-300">Use your model as the foundation for realistic test records.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div id="data-type-example" class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500 dark:text-gray-400">
                                Example data type
                            </p>
                            <h2 class="mt-2 text-xl font-semibold tracking-tight text-gray-900 dark:text-white">Customer profile</h2>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">A practical starting point for customer test data.</p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            Preview
                        </span>
                    </div>

                    <div class="mt-6 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-4 border-b border-gray-200 bg-gray-50 px-4 py-3 text-xs font-medium uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400">
                            <span>Field</span>
                            <span>Type</span>
                        </div>
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">first_name</p>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Required</p>
                                </div>
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Text</span>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">email</p>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Required · Unique</p>
                                </div>
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Email</span>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-4 py-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">account_status</p>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Options: active, pending</p>
                                </div>
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">Choice</span>
                            </div>
                        </div>
                    </div>

                    <p class="mt-4 text-xs leading-5 text-gray-500 dark:text-gray-400">
                        Example only — customize fields and rules to match your own application.
                    </p>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
