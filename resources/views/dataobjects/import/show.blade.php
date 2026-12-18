<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Import objects from a CSV file') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Step 3 of 3: :file into :type.', ['file' => $import->original_name, 'type' => $import->dataType->display_name]) }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 sm:px-6 lg:px-8"
            x-data="{
                progress: @js($progress),
                failedRequest: false,
                queued: @js($import->isQueued()),
                stalled: false,
                // A queue worker runs the import: only look at how far it is, and offer to carry on
                // in this browser when nothing moves (for instance because no worker is running).
                async follow() {
                    let lastChange = Date.now();
                    while (this.queued && this.progress.status !== 'completed') {
                        await new Promise(resolve => setTimeout(resolve, 2000));
                        try {
                            const response = await fetch(@js(route('dataobjects.import.progress', $import)), { headers: { 'Accept': 'application/json' } });
                            if (! response.ok) { throw new Error(response.status); }
                            const progress = await response.json();
                            if (progress.processed !== this.progress.processed) { lastChange = Date.now(); }
                            this.progress = progress;
                        } catch (error) {
                            // A failed look is not a problem, try again.
                        }
                        this.stalled = this.progress.status !== 'completed' && Date.now() - lastChange > 30000;
                    }
                    if (this.progress.status === 'completed') { window.location.reload(); }
                },
                carryOnHere() {
                    this.queued = false;
                    this.stalled = false;
                    this.run();
                },
                async run() {
                    this.failedRequest = false;
                    while (this.progress.status !== 'completed') {
                        try {
                            const response = await fetch(@js(route('dataobjects.import.process', $import)), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                            });
                            if (! response.ok) { throw new Error(response.status); }
                            this.progress = await response.json();
                        } catch (error) {
                            this.failedRequest = true;
                            return;
                        }
                    }
                    window.location.reload();
                },
            }"
            @if (! $import->isCompleted()) x-init="queued ? follow() : run()" @endif>

            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800" aria-live="polite">
                @if ($import->isCompleted())
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('The import is finished') }}</h3>
                @else
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('Importing…') }}</h3>
                @endif

                <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                    role="progressbar" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress.percentage">
                    <div class="h-full rounded-full bg-blue-700 transition-all duration-300" x-bind:style="'width: ' + progress.percentage + '%'"></div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Handled') }}</dt>
                        <dd class="mt-0.5 text-gray-900 dark:text-white"><span x-text="progress.processed">{{ $progress['processed'] }}</span> / <span x-text="progress.total">{{ $progress['total'] }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Created') }}</dt>
                        <dd class="mt-0.5 text-green-700 dark:text-green-400" x-text="progress.created">{{ $progress['created'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Skipped') }}</dt>
                        <dd class="mt-0.5 text-red-700 dark:text-red-400" x-text="progress.failed">{{ $progress['failed'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Progress') }}</dt>
                        <dd class="mt-0.5 text-gray-900 dark:text-white"><span x-text="progress.percentage">{{ $progress['percentage'] }}</span>%</dd>
                    </div>
                </dl>

                @if (! $import->isCompleted())
                    <p x-show="failedRequest" x-cloak role="alert" class="mt-4 text-sm text-red-700 dark:text-red-300">
                        {{ __('The import was interrupted. Nothing is lost: continue where it stopped.') }}
                    </p>
                    @if ($import->isQueued())
                        <p x-show="queued && ! stalled" x-cloak class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                            {{ __('The import runs in the background. You can leave this page and come back later.') }}
                        </p>
                        <div x-show="stalled" x-cloak role="alert" class="mt-4">
                            <p class="text-sm text-amber-800 dark:text-amber-300">{{ __('Nothing has happened for a while. The background worker may not be running.') }}</p>
                            <button type="button" x-on:click="carryOnHere()"
                                class="mt-2 inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800">
                                {{ __('Carry on in this browser') }}
                            </button>
                        </div>
                    @endif
                    <button type="button" x-show="failedRequest" x-cloak x-on:click="run()"
                        class="mt-2 inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800">
                        {{ __('Continue') }}
                    </button>

                    <noscript>
                        <form method="POST" action="{{ route('dataobjects.import.process', $import) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">{{ __('Import the next rows') }}</button>
                        </form>
                    </noscript>
                @endif
            </section>

            @if ($import->isCompleted())
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __(':created objects were created and :failed rows were skipped.', ['created' => $import->created_rows, 'failed' => $import->failed_rows]) }}
                </p>

                @if ($import->failed_rows > 0)
                    <section aria-labelledby="skipped-heading" class="rounded-xl border border-red-200 bg-red-50 p-5 dark:border-red-900 dark:bg-red-950/40">
                        <h3 id="skipped-heading" class="text-sm font-semibold text-red-900 dark:text-red-200">{{ __('Rows that were skipped') }}</h3>
                        <p class="mt-1 text-xs text-red-800 dark:text-red-300">{{ __('Row numbers are the rows of the file, counting the header row. Fix these rows in the file and import them again.') }}</p>
                        <ul class="mt-3 space-y-2 text-sm text-red-900 dark:text-red-200">
                            @foreach ($import->errors ?? [] as $error)
                                <li><span class="font-semibold">{{ __('Row :row', ['row' => $error['row']]) }}:</span> {{ implode(' ', $error['messages']) }}</li>
                            @endforeach
                        </ul>
                        @if ($import->failed_rows > count($import->errors ?? []))
                            <p class="mt-3 text-xs text-red-800 dark:text-red-300">{{ __('Only the first :count skipped rows are listed.', ['count' => count($import->errors ?? [])]) }}</p>
                        @endif
                        @if ($import->hasSkippedFile())
                            <a href="{{ route('dataobjects.import.skipped', $import) }}"
                                class="mt-4 inline-flex items-center justify-center rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-red-800 shadow-xs ring-1 ring-red-300 transition hover:bg-red-100 dark:bg-gray-800 dark:text-red-200 dark:ring-red-800">
                                {{ __('Download the skipped rows (CSV)') }}
                            </a>
                            <p class="mt-2 text-xs text-red-800 dark:text-red-300">{{ __('The file has every skipped row with the reason in the last column. Fix the rows, then import the file again.') }}</p>
                        @endif
                    </section>
                @endif

                @can('dataobject.bulk_delete')
                    @if ($remaining > 0 && $isOwner)
                        <section aria-labelledby="undo-heading" class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                            <h3 id="undo-heading" class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Imported the wrong file?') }}</h3>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                {{ trans_choice('{1} :count object created by this import still exists. You can delete it. Objects that somebody claimed are kept.|[2,*] :count objects created by this import still exist. You can delete them all. Objects that somebody claimed are kept.', $remaining) }}
                            </p>
                            <button type="button" x-on:click="$dispatch('open-modal', 'confirm-remove-import')"
                                class="mt-3 inline-flex items-center justify-center rounded-lg border border-red-700 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 dark:border-red-300 dark:text-red-300 dark:hover:bg-gray-700">
                                {{ __('Delete the imported objects') }}
                            </button>
                        </section>

                        <x-confirm-dialog name="confirm-remove-import"
                            :title="__('Delete the imported objects?')"
                            :message="trans_choice('{1} :count object created by this import is deleted for good.|[2,*] :count objects created by this import are deleted for good.', $remaining)"
                            :action="route('dataobjects.import.objects.destroy', $import)" method="DELETE"
                            :confirm="__('Delete the imported objects')" />
                    @endif
                @endcan

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('dataobjects.list', $import->data_type_id) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                        {{ __('View the objects') }}
                    </a>
                    <a href="{{ route('dataobjects.import.create', ['data_type' => $import->data_type_id]) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Import another file') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
