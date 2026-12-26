<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Objects in :type', ['type' => $selectedDataType->display_name]) }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Showing the objects saved for this data type.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('dataobject.create')
                    <a href="{{ route('dataobjects.import.create', ['data_type' => $selectedDataType->id]) }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Import from CSV') }}
                    </a>
                @endcan
                <a href="{{ route('dataobjects.create', ['data_type' => $selectedDataType->id]) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                    {{ __('Add object to :type', ['type' => $selectedDataType->display_name]) }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dataobjects.index') }}"
                class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to type overview') }}
            </a>

            @php($canClaimMany = auth()->user()->can('dataobject.bulk_claim'))
            @php($canDeleteMany = auth()->user()->can('dataobject.bulk_delete'))
            @php($canSelect = $canClaimMany || $canDeleteMany)
            <section aria-labelledby="objects-heading" class="flex flex-col gap-4"
                x-data="{ selected: [], selectable: @js($dataObjects->getCollection()->whereNull('claim')->pluck('id')->map(fn ($id) => (string) $id)->values()) }">
                @if ($dataObjects->isEmpty())
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ __('This data type does not have any objects yet.') }}
                    </div>
                @else
                    @if ($canSelect)
                    <div x-show="selected.length > 0" x-cloak role="status"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 dark:border-blue-900 dark:bg-blue-950/40">
                        <p class="text-sm font-medium text-blue-900 dark:text-blue-200" x-text="@js(__('Selected:')) + ' ' + selected.length"></p>
                        <div class="flex flex-wrap gap-3">
                            @if ($canClaimMany)
                                <button type="button" x-on:click="$dispatch('open-modal', 'bulk-claim')"
                                    class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                                    {{ __('Claim selected') }}
                                </button>
                            @endif
                            @if ($canDeleteMany)
                                <button type="button" x-on:click="$dispatch('open-modal', 'bulk-delete')"
                                    class="inline-flex items-center justify-center rounded-lg border border-red-700 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 dark:border-red-300 dark:text-red-300 dark:hover:bg-gray-700">
                                    {{ __('Delete selected') }}
                                </button>
                            @endif
                        </div>
                    </div>

                    @endif

                    @if ($canClaimMany)
                    <x-modal name="bulk-claim" :show="false" max-width="md" focusable>
                        <form method="POST" action="{{ route('dataobjects.bulk.claim') }}" class="p-6">
                            @csrf
                            <template x-for="id in selected" :key="id"><input type="hidden" name="objects[]" x-bind:value="id"></template>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Claim the selected objects') }}</h2>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ __('They no longer show up in other people\'s search results. Both fields are optional and apply to every selected object.') }}</p>
                            <div class="mt-4">
                                <label for="bulk_test_ids" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Test IDs') }}</label>
                                <input id="bulk_test_ids" name="test_ids" type="text" maxlength="255"
                                    class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div class="mt-4">
                                <label for="bulk_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Reason') }}</label>
                                <textarea id="bulk_reason" name="reason" rows="3" maxlength="1000"
                                    class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"></textarea>
                            </div>
                            <div class="mt-6 flex justify-end gap-3">
                                <x-secondary-button type="button" x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                                <x-primary-button>{{ __('Claim selected') }}</x-primary-button>
                            </div>
                        </form>
                    </x-modal>
                    @endif

                    @if ($canDeleteMany)
                        <x-confirm-dialog name="bulk-delete"
                            :title="__('Delete the selected objects?')"
                            :message="__('The selected objects are deleted for good. Objects that somebody claimed are kept.')"
                            :action="route('dataobjects.bulk.destroy')" method="DELETE"
                            :confirm="__('Delete selected')">
                            <template x-for="id in selected" :key="id"><input type="hidden" name="objects[]" x-bind:value="id"></template>
                        </x-confirm-dialog>
                    @endif

                    <div
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-900/50">
                                    <tr>
                                        @if ($canSelect)
                                            <th scope="col" class="w-10 px-6 py-3">
                                                <input type="checkbox" aria-label="{{ __('Select all') }}"
                                                    x-bind:checked="selectable.length > 0 && selected.length === selectable.length"
                                                    x-on:change="selected = $event.target.checked ? [...selectable] : []">
                                            </th>
                                        @endif
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            {{ __('Object') }}
                                        </th>
                                        <th scope="col"
                                            class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            {{ __('Created') }}
                                        </th>
                                        <th scope="col"
                                            class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            <span class="sr-only">{{ __('Actions') }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($dataObjects as $dataObject)
                                        @php($valuesVisible = $dataObject->valuesVisibleTo(auth()->user()))
                                        @php($name = $valuesVisible ? $dataObject->display_name : \App\Support\ValueMasker::mask($dataObject->display_name))
                                        <tr>
                                            @if ($canSelect)
                                                <td class="w-10 px-6 py-4">
                                                    <input type="checkbox" x-model="selected" value="{{ $dataObject->id }}"
                                                        @disabled($dataObject->claim !== null)
                                                        aria-label="{{ __('Select :name', ['name' => $name]) }}">
                                                </td>
                                            @endif
                                            <td
                                                class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $name }}
                                                @if ($dataObject->claim !== null)
                                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">{{ __('Claimed') }}</span>
                                                @endif
                                            </td>
                                            <td
                                                class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                                {{ $dataObject->created_at->format('M j, Y') }}
                                            </td>
                                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                                <div class="flex justify-end gap-4">
                                                    
                                                    @can('dataobject.read')
                                                        <a href="{{ route('dataobjects.show', $dataObject) }}"
                                                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                            {{ __('View details') }}
                                                        </a>
                                                    @endcan

                                                    @if ($valuesVisible && auth()->user()->can('dataobject.update'))
                                                        <a href="{{ route('dataobjects.edit', $dataObject) }}"
                                                            class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">
                                                            {{ __('Edit') }}
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    {{ $dataObjects->links() }}
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
