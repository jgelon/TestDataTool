<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('My data') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('The objects you claimed. They stay out of other people\'s search results until you unclaim them.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            @error('claims')
                <p class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>
            @enderror

            @if ($claims->total() === 0)
                <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('You have not claimed any objects.') }}
                    <a href="{{ route('search.index') }}" class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ __('Search data') }}</a>
                </div>
            @else
                <form id="unclaim-selected" method="POST" action="{{ route('my-data.unclaim') }}">@csrf</form>
                <form id="unclaim-all" method="POST" action="{{ route('my-data.unclaim-all') }}">@csrf</form>

                <div class="flex flex-wrap items-center justify-between gap-3" x-data="{ none: false }">
                    <p class="text-sm text-gray-600 dark:text-gray-400" role="status">
                        {{ trans_choice('{1} :count claimed object|[0,*] :count claimed objects', $claims->total()) }}
                    </p>
                    <div class="flex gap-3">
                        <button type="button"
                            x-on:click="if (document.querySelector('input[name=\'claims[]\']:checked')) { none = false; $dispatch('open-modal', 'confirm-unclaim-selected'); } else { none = true; }"
                            class="inline-flex items-center justify-center rounded-lg border border-red-700 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600 dark:border-red-300 dark:text-red-300 dark:hover:bg-gray-700">
                            {{ __('Unclaim selected') }}
                        </button>
                        <button type="button" x-on:click="$dispatch('open-modal', 'confirm-unclaim-all')"
                            class="inline-flex items-center justify-center rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600">
                            {{ __('Unclaim all') }}
                        </button>
                    </div>
                    <p x-show="none" x-cloak role="alert" class="basis-full text-sm text-red-700 dark:text-red-300">
                        {{ __('Select at least one object to unclaim.') }}
                    </p>
                </div>

                <x-confirm-dialog name="confirm-unclaim-selected"
                    :title="__('Unclaim the selected objects?')"
                    :message="__('They show up in other people\'s search results again, and their values are masked for you.')"
                    form="unclaim-selected" :confirm="__('Unclaim selected')" />

                <x-confirm-dialog name="confirm-unclaim-all"
                    :title="__('Unclaim all your objects?')"
                    :message="__('All :count objects you claimed show up in other people\'s search results again, and their values are masked for you.', ['count' => $claims->total()])"
                    form="unclaim-all" :confirm="__('Unclaim all')" />

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th scope="col" class="w-10 px-6 py-3">
                                        <input type="checkbox" aria-label="{{ __('Select all') }}"
                                            x-data x-on:change="document.querySelectorAll('input[name=\'claims[]\']').forEach(box => box.checked = $event.target.checked)"
                                            class="rounded border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                    </th>
                                    @foreach ([__('Object'), __('Data type'), __('Test IDs'), __('Reason'), __('Claimed on')] as $heading)
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $heading }}</th>
                                    @endforeach
                                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($claims as $row)
                                    @php($claim = $row['claim'])
                                    <tr>
                                        <td class="px-6 py-4">
                                            <input type="checkbox" name="claims[]" value="{{ $claim->id }}" form="unclaim-selected"
                                                aria-label="{{ __('Select :name', ['name' => $row['name']]) }}"
                                                class="rounded border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->dataObject->dataType->display_name }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->test_ids ?? '—' }}</td>
                                        <td class="max-w-xs break-words px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->reason ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $claim->created_at->format('M j, Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <a href="{{ route('search.show', $claim->data_object_id) }}"
                                                class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ __('View details') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{ $claims->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
