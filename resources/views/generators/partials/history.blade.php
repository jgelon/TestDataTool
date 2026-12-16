<section aria-labelledby="generator-history-heading">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 id="generator-history-heading" class="text-lg font-semibold text-gray-900 dark:text-white">
                {{ __('Generator history') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Only you can see your generated values.') }}
            </p>
        </div>
    </div>

    @if ($history->isEmpty())
        <div class="mt-4 rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
            {{ __('You have not generated any values yet.') }}
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($history as $entry)
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <h3 class="font-semibold text-gray-900 dark:text-white">
                                    {{ $entry->generator_name }}
                                </h3>
                                <time class="text-xs text-gray-500 dark:text-gray-400" datetime="{{ $entry->created_at?->toIso8601String() }}">
                                    {{ __('Generated :date', ['date' => $entry->created_at?->format('Y-m-d H:i')]) }}
                                </time>
                            </div>

                            @if ($entry->settings)
                                <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @foreach ($entry->settings as $label => $value)
                                        <div class="min-w-0">
                                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                                {{ $label }}
                                            </dt>
                                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                                                {{ $value }}
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach ($entry->data as $label => $value)
                                    <div class="min-w-0">
                                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                            {{ $label }}
                                        </dt>
                                        <dd class="mt-1 break-all font-mono text-sm text-gray-900 dark:text-white">
                                            {{ $value }}
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>

                        @can('generators.delete')
                            <form method="POST" action="{{ route('generators.history.destroy', ['history' => $entry->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        aria-label="{{ __('Delete generated value') }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-red-300 px-3.5 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-5">
            {{ $history->links() }}
        </div>
    @endif
</section>
