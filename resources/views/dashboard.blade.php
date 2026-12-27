@php
    $card = 'rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800';
    $link = 'font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200';
    $primaryButton = 'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800';
    $healthBadge = [
        'uploaded' => ['Uploaded', 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200'],
        'running' => ['Running', 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200'],
        'completed' => ['Completed', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200'],
        'stalled' => ['Stalled', 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200'],
        'failed' => ['Failed', 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-200'],
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-application-logo-full class="mb-5 hidden h-12 w-auto sm:block" aria-hidden="true" />
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-blue-400">
                    {{ __('Workspace overview') }}
                </p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                    {{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}
                </h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600 dark:text-gray-300">
                    {{ __('Find test data, claim what you use and keep track of what is yours.') }}
                </p>
            </div>

            @can('dataobject.search')
                <a href="{{ route('search.index') }}" class="{{ $primaryButton }}">
                    {{ __('Search data') }}
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" />
                    </svg>
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">

            @if ($attentionCount > 0)
                <div role="status"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <p>{{ trans_choice('{1} :count import is stalled or failed.|[0,*] :count imports are stalled or failed.', $attentionCount) }}</p>
                    <a href="{{ route('admin.imports.index') }}" class="{{ $link }}">{{ __('Review imports') }}</a>
                </div>
            @endif

            <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <article class="{{ $card }} p-5">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Data types') }}</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($dataTypeCount) }}</p>
                    <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Structures your test data follows.') }}</p>
                </article>
                <article class="{{ $card }} p-5">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Objects') }}</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($objectCount) }}</p>
                    <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Test records in total.') }}</p>
                </article>
                <article class="{{ $card }} p-5">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Available') }}</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-emerald-700 dark:text-emerald-300">{{ number_format($availableCount) }}</p>
                    <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('Not claimed, ready to be found.') }}</p>
                </article>
                <article class="{{ $card }} p-5">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ __('Claimed') }}</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ number_format($claimedCount) }}</p>
                    <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">
                        {{ trans_choice('{1} :count of them is yours.|[0,*] :count of them are yours.', $myClaimCount) }}
                    </p>
                </article>
            </section>

            @if ($dataTypeCount === 0)
                <section id="quick-start" aria-labelledby="quick-start-heading" class="{{ $card }} p-6 sm:p-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-400">{{ __('Quick start') }}</p>
                    <h2 id="quick-start-heading" class="mt-2 text-xl font-semibold tracking-tight text-gray-900 dark:text-white">
                        {{ __('Set up your first data type') }}
                    </h2>
                    <ol class="mt-6 grid gap-5 md:grid-cols-3">
                        @foreach ([
                            ['01', __('Define a data type'), __('Give it a name and add the properties you need, such as an email address or a status.')],
                            ['02', __('Add objects'), __('Create objects one by one, generate values, or import a CSV file for a mass import.')],
                            ['03', __('Search and claim'), __('Testers find an object, claim it with their test ids and reason, and it stays theirs until released.')],
                        ] as [$number, $title, $text])
                            <li class="flex gap-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ $number }}</span>
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
                                    <p class="mt-1 text-sm leading-5 text-gray-600 dark:text-gray-300">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    @can('datatype.create')
                        <a href="{{ route('datatypes.create') }}" class="{{ $primaryButton }} mt-6">{{ __('Create a data type') }}</a>
                    @else
                        <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">{{ __('Ask an administrator to create the first data type.') }}</p>
                    @endcan
                </section>
            @else
                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="flex flex-col gap-6 lg:col-span-2">
                        <section aria-labelledby="my-claims-heading" class="{{ $card }}">
                            <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                <h2 id="my-claims-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Your latest claims') }}</h2>
                                <a href="{{ route('my-data.index') }}" class="text-sm {{ $link }}">{{ __('All my data') }}</a>
                            </div>
                            @forelse ($myClaims as $claim)
                                <a href="{{ route('search.show', $claim->dataObject) }}"
                                    class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-3.5 last:border-b-0 hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-600 dark:border-gray-700/60 dark:hover:bg-gray-900/40">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $claim->dataObject->display_name }}</span>
                                        <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                            {{ $claim->dataObject->dataType->display_name }}@if ($claim->test_ids) · {{ $claim->test_ids }}@endif
                                        </span>
                                    </span>
                                    <time datetime="{{ $claim->created_at->toIso8601String() }}" title="{{ $claim->created_at }}"
                                        class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $claim->created_at->diffForHumans() }}</time>
                                </a>
                            @empty
                                <p class="px-5 py-6 text-sm text-gray-600 dark:text-gray-300">
                                    {{ __('You have not claimed any objects.') }}
                                    @can('dataobject.search')
                                        <a href="{{ route('search.index') }}" class="{{ $link }}">{{ __('Search data') }}</a>
                                    @endcan
                                </p>
                            @endforelse
                        </section>

                        <section aria-labelledby="types-heading" class="{{ $card }}">
                            <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                <h2 id="types-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Data types') }}</h2>
                                @can('datatype.read')
                                    <a href="{{ route('datatypes.index') }}" class="text-sm {{ $link }}">{{ __('All data types') }}</a>
                                @endcan
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        <tr>
                                            <th scope="col" class="px-5 py-3">{{ __('Data type') }}</th>
                                            <th scope="col" class="px-3 py-3 text-right">{{ __('Objects') }}</th>
                                            <th scope="col" class="px-3 py-3 text-right">{{ __('Available') }}</th>
                                            <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                        @foreach ($dataTypes as $dataType)
                                            <tr>
                                                <th scope="row" class="px-5 py-3 text-left font-medium text-gray-900 dark:text-white">{{ $dataType->display_name }}</th>
                                                <td class="px-3 py-3 text-right tabular-nums text-gray-700 dark:text-gray-200">{{ number_format($dataType->objects_count) }}</td>
                                                <td class="px-3 py-3 text-right tabular-nums text-gray-700 dark:text-gray-200">{{ number_format($dataType->objects_count - $dataType->claimed_objects_count) }}</td>
                                                <td class="px-5 py-3 text-right">
                                                    @can('dataobject.search')
                                                        <a href="{{ route('search.index', ['data_type' => $dataType->id]) }}" class="{{ $link }}">{{ __('Search') }}</a>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <div class="flex flex-col gap-6">
                        <section aria-labelledby="actions-heading" class="{{ $card }} p-5">
                            <h2 id="actions-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Quick actions') }}</h2>
                            <ul class="mt-3 flex flex-col gap-2 text-sm">
                                @can('dataobject.search')
                                    <li><a href="{{ route('search.index') }}" class="{{ $link }}">{{ __('Search data') }}</a></li>
                                @endcan
                                <li><a href="{{ route('my-data.index') }}" class="{{ $link }}">{{ __('My data') }}</a></li>
                                @can('dataobject.create')
                                    <li><a href="{{ route('dataobjects.create') }}" class="{{ $link }}">{{ __('Create an object') }}</a></li>
                                    <li><a href="{{ route('dataobjects.import.create') }}" class="{{ $link }}">{{ __('Import objects from CSV') }}</a></li>
                                @endcan
                                @can('generators.read')
                                    <li><a href="{{ route('generators.index') }}" class="{{ $link }}">{{ __('Generate values') }}</a></li>
                                @endcan
                                @can('datatype.create')
                                    <li><a href="{{ route('datatypes.create') }}" class="{{ $link }}">{{ __('Create a data type') }}</a></li>
                                @endcan
                            </ul>
                        </section>

                        @if ($myImports->isNotEmpty())
                            <section aria-labelledby="imports-heading" class="{{ $card }} p-5">
                                <h2 id="imports-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Your latest imports') }}</h2>
                                <ul class="mt-3 flex flex-col gap-3">
                                    @foreach ($myImports as $import)
                                        @php([$label, $badge] = $healthBadge[$import->health()] ?? $healthBadge['uploaded'])
                                        <li>
                                            <a href="{{ route('dataobjects.import.show', $import) }}" class="flex items-center justify-between gap-3 text-sm hover:underline">
                                                <span class="min-w-0 truncate text-gray-900 dark:text-white">{{ $import->dataType?->display_name ?? __('Unknown') }}</span>
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ __($label) }}</span>
                                            </a>
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __(':created of :total rows imported', ['created' => number_format($import->created_rows ?? 0), 'total' => number_format($import->total_rows)]) }}
                                                · {{ $import->created_at->diffForHumans() }}
                                            </p>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($latestClaims->isNotEmpty())
                            <section aria-labelledby="latest-claims-heading" class="{{ $card }} p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <h2 id="latest-claims-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Latest claims by everyone') }}</h2>
                                    <a href="{{ route('admin.claims.index') }}" class="text-sm {{ $link }}">{{ __('All claims') }}</a>
                                </div>
                                <ul class="mt-3 flex flex-col gap-3">
                                    @foreach ($latestClaims as $claim)
                                        <li class="text-sm">
                                            <p class="text-gray-900 dark:text-white">{{ $claim->user->name }} · {{ $claim->dataObject->dataType->display_name }}</p>
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $claim->created_at->diffForHumans() }}</p>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if ($activity->isNotEmpty())
                            <section aria-labelledby="activity-heading" class="{{ $card }} p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <h2 id="activity-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Recent activity') }}</h2>
                                    <a href="{{ route('audit.index') }}" class="text-sm {{ $link }}">{{ __('Audit log') }}</a>
                                </div>
                                <ul class="mt-3 flex flex-col gap-3">
                                    @foreach ($activity as $entry)
                                        <li class="text-sm">
                                            <p class="text-gray-900 dark:text-white">{{ $entry->eventLabel() }}</p>
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {{ $entry->actorName() }}@if ($entry->subject_label) · {{ $entry->subject_label }}@endif · {{ $entry->created_at->diffForHumans() }}
                                            </p>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
