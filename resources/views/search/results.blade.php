<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Search results') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Showing objects of type :type.', ['type' => $dataType->display_name]) }}
                </p>
            </div>
            <a href="{{ $modifyUrl }}"
                class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                {{ __('Modify search') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">

            <section aria-labelledby="criteria-heading"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                <h3 id="criteria-heading"
                    class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ __('Your search') }}
                </h3>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @if ($term !== null)
                        <li class="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-800 dark:bg-gray-700 dark:text-gray-100">
                            <span class="font-semibold">{{ __('Search value') }}:</span> {{ $term }}
                        </li>
                    @endif
                    @foreach ($criteria as $criterion)
                        <li class="rounded-full bg-blue-100 px-3 py-1 text-sm text-blue-900 dark:bg-blue-900/50 dark:text-blue-100">
                            <span class="font-semibold">{{ $criterion['label'] }}:</span>
                            {{ implode(', ', $criterion['values']) }}
                        </li>
                    @endforeach
                </ul>
            </section>

            <p class="text-sm text-gray-600 dark:text-gray-400" role="status">
                {{ trans_choice('{1} :count result|[0,*] :count results', $results->total()) }}
            </p>

            <section aria-label="{{ __('Search results') }}" class="flex flex-col gap-4">
                @forelse ($results as $result)
                    <article
                        class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                                {{ $result['display_name'] }}
                            </h3>
                            <dl class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                                @foreach ($result['values'] as $value)
                                    <div class="min-w-0">
                                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            {{ $value['label'] }}
                                        </dt>
                                        <dd class="mt-0.5 break-words font-mono text-sm text-gray-900 dark:text-gray-100">
                                            @if ($value['value'] !== null)
                                                {{ $value['value'] }}
                                            @else
                                                <span class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>

                        {{-- The claim flow is not built yet; the object and its masked properties stay hidden until it is. --}}
                        <button type="button" disabled aria-disabled="true"
                            title="{{ __('Claiming is not available yet') }}"
                            class="inline-flex shrink-0 cursor-not-allowed items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-400 dark:border-gray-600 dark:text-gray-500">
                            {{ __('Claim to reveal') }}
                        </button>
                    </article>
                @empty
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ __('No objects match your search.') }}
                        <a href="{{ $modifyUrl }}"
                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                            {{ __('Modify search') }}
                        </a>
                    </div>
                @endforelse
            </section>

            {{ $results->links() }}
        </div>
    </div>
</x-app-layout>
