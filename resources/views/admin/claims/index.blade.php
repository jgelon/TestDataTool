<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ __('Claims') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Every claim on a data object, by everybody.') }}
                </p>
            </div>
            @can('admin.claim.delete')
                @if ($claims->total() > 0)
                    <button type="button" x-data x-on:click.prevent="$dispatch('open-modal', 'remove-many-claims')"
                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-red-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800">
                        {{ __('Remove claims…') }}
                    </button>
                @endif
            @endcan
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            @error('before')
                <p class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>
            @enderror

            @if ($claims->total() === 0)
                <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('Nothing is claimed at the moment.') }}
                </div>
            @else
                <p class="text-sm text-gray-600 dark:text-gray-400" role="status">
                    {{ trans_choice('{1} :count claim|[0,*] :count claims', $claims->total()) }}
                </p>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    @foreach ([__('Object'), __('Data type'), __('Claimed by'), __('Test IDs'), __('Reason'), __('Claimed on')] as $heading)
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $heading }}</th>
                                    @endforeach
                                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($claims as $row)
                                    @php($claim = $row['claim'])
                                    <tr x-data>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm text-gray-900 dark:text-white">{{ $row['masked_name'] }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->dataObject->dataType->display_name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $claim->user?->name ?? __('Unknown') }}
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $claim->user?->email }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->test_ids ?? '—' }}</td>
                                        <td class="max-w-xs break-words px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->reason ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->created_at->format('M j, Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex justify-end gap-4">
                                                <a href="{{ route('search.show', $claim->data_object_id) }}"
                                                    class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ __('View details') }}</a>
                                                @can('admin.claim.delete')
                                                    <button type="button" x-on:click.prevent="$dispatch('open-modal', 'remove-claim-{{ $claim->id }}')"
                                                        class="font-semibold text-red-700 hover:text-red-900 dark:text-red-300 dark:hover:text-red-200">{{ __('Unclaim') }}</button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{ $claims->links() }}

                @can('admin.claim.delete')
                    @foreach ($claims as $row)
                        <x-confirm-dialog name="remove-claim-{{ $row['claim']->id }}"
                            :title="__('Unclaim :name?', ['name' => $row['masked_name']])"
                            :message="__('The object is available in the search results again. The claim of :user is removed.', ['user' => $row['claim']->user?->name ?? __('Unknown')])"
                            :action="route('admin.claims.destroy', $row['claim'])" method="DELETE"
                            :confirm="__('Unclaim')" />
                    @endforeach

                    <x-confirm-dialog name="remove-many-claims"
                        :title="__('Remove claims')"
                        :message="__('Removes the claims of everybody. The objects show up in the search results again. This cannot be undone.')"
                        :action="route('admin.claims.destroy-many')" method="DELETE"
                        :confirm="__('Remove claims')">
                        <div class="mt-4 flex flex-col gap-3" x-data="{ scope: @js(old('scope', 'before')) }">
                            <label class="flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                                <input type="radio" name="scope" value="before" x-model="scope"
                                    class="mt-0.5 border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                <span>{{ __('Only the claims made before a moment, for instance a reset of the test environment') }}</span>
                            </label>
                            <div class="ms-6">
                                <label for="remove-before" class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Claims made before (time zone :zone)', ['zone' => $timezone]) }}</label>
                                <input id="remove-before" type="datetime-local" name="before" value="{{ old('before') }}"
                                    x-bind:disabled="scope !== 'before'" x-bind:required="scope === 'before'"
                                    class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 disabled:opacity-50 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            </div>
                            <label class="flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                                <input type="radio" name="scope" value="all" x-model="scope"
                                    class="mt-0.5 border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                <span>{{ __('All claims, whenever they were made') }}</span>
                            </label>
                        </div>
                    </x-confirm-dialog>
                @endcan
            @endif
        </div>
    </div>
</x-app-layout>
