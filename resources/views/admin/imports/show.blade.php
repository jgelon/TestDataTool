<x-app-layout>
    @php($health = $import->health())
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">{{ $import->original_name }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Import into :type by :user', ['type' => $import->dataType->display_name, 'user' => $import->user?->name ?? __('Unknown')]) }}
                </p>
            </div>
            @include('admin.imports._badge', ['health' => $health])
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8" x-data>
            <a href="{{ route('admin.imports.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to the imports') }}
            </a>

            @if ($import->failure)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <p class="font-semibold">{{ __('The import stopped with this error:') }}</p>
                    <p class="mt-1 break-words font-mono text-xs">{{ $import->failure }}</p>
                </div>
            @elseif ($health === 'stalled')
                <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ __('Nothing has happened since :time. The browser of the person who started it was closed, or the queue worker is not running.', ['time' => $import->updated_at->timezone($timezone)->format('M j, Y H:i')]) }}
                </div>
            @endif

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                <div class="h-3 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percentage'] }}">
                    <div class="h-full rounded-full bg-blue-700" style="width: {{ $progress['percentage'] }}%"></div>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    @foreach ([
                        __('Rows with data') => $import->total_rows,
                        __('Handled') => $import->processed_rows,
                        __('Created') => $import->created_rows,
                        __('Skipped') => $import->failed_rows,
                        __('Started') => $import->created_at->timezone($timezone)->format('M j, Y H:i'),
                        __('Last activity') => $import->updated_at->timezone($timezone)->format('M j, Y H:i'),
                        __('Finished') => $import->completed_at?->timezone($timezone)->format('M j, Y H:i') ?? '—',
                        __('Run by') => $import->isQueued() ? __('Queue worker') : __('Browser'),
                        __('Delimiter') => $import->delimiter === "\t" ? __('Tab') : $import->delimiter,
                        __('Header row') => $import->has_header ? __('Yes') : __('No'),
                        __('Columns') => $import->column_count,
                        __('File still available') => $import->fileAvailable() ? __('Yes') : __('No'),
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-6 flex flex-wrap gap-3">
                    @can('admin.import.manage')
                        @if ($import->needsAttention())
                            <form method="POST" action="{{ route('admin.imports.resume', $import) }}">
                                @csrf
                                <x-primary-button>{{ __('Resume') }}</x-primary-button>
                            </form>
                        @endif
                        @if ($health !== 'running')
                            <button type="button" x-on:click="$dispatch('open-modal', 'remove-import')"
                                class="inline-flex items-center justify-center rounded-lg border border-red-700 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 dark:border-red-300 dark:text-red-300 dark:hover:bg-gray-700">
                                {{ __('Remove') }}
                            </button>
                        @endif
                        @if ($import->status !== 'uploaded')
                            <a href="{{ route('dataobjects.import.show', $import) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                {{ __('Open the import page') }}
                            </a>
                        @endif
                    @endcan
                </div>
            </section>

            @if ($import->failed_rows > 0)
                <section aria-labelledby="skipped-heading" class="rounded-xl border border-red-200 bg-red-50 p-5 dark:border-red-900 dark:bg-red-950/40">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 id="skipped-heading" class="text-sm font-semibold text-red-900 dark:text-red-200">{{ trans_choice('{1} :count row was skipped|[2,*] :count rows were skipped', $import->failed_rows) }}</h3>
                        @if ($import->hasSkippedFile())
                            <a href="{{ route('dataobjects.import.skipped', $import) }}"
                                class="inline-flex items-center justify-center rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-red-800 shadow-xs ring-1 ring-red-300 transition hover:bg-red-100 dark:bg-gray-800 dark:text-red-200 dark:ring-red-800">
                                {{ __('Download the skipped rows (CSV)') }}
                            </a>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-red-800 dark:text-red-300">{{ __('Row numbers are the rows of the file, counting the header row.') }}</p>
                    <ul class="mt-3 space-y-2 text-sm text-red-900 dark:text-red-200">
                        @foreach ($import->errors ?? [] as $error)
                            <li><span class="font-semibold">{{ __('Row :row', ['row' => $error['row']]) }}:</span> {{ implode(' ', $error['messages']) }}</li>
                        @endforeach
                    </ul>
                    @if ($import->failed_rows > count($import->errors ?? []))
                        <p class="mt-3 text-xs text-red-800 dark:text-red-300">{{ __('Only the first :count skipped rows are listed.', ['count' => count($import->errors ?? [])]) }}</p>
                    @endif
                </section>
            @endif

            @can('admin.import.manage')
                @if ($health !== 'running')
                    <x-confirm-dialog name="remove-import"
                        :title="__('Remove this import?')"
                        :message="__('The import and its files are removed. Objects that were already created stay.')"
                        :action="route('admin.imports.destroy', $import)" method="DELETE"
                        :confirm="__('Remove')" />
                @endif
            @endcan
        </div>
    </div>
</x-app-layout>
