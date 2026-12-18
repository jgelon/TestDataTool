<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ __('Imports') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('The CSV imports of everybody. Resume imports that failed or stalled, or look at the rows that were skipped.') }}
            </p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            @if ($attentionCount > 0 && $filter !== 'attention')
                <p role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ trans_choice('{1} :count import has failed or stalled.|[2,*] :count imports have failed or stalled.', $attentionCount) }}
                    <a href="{{ route('admin.imports.index', ['status' => 'attention']) }}" class="font-semibold underline">{{ __('Show them') }}</a>
                </p>
            @endif

            <nav aria-label="{{ __('Filter') }}" class="flex flex-wrap gap-2">
                @foreach ($filters as $option)
                    <a href="{{ route('admin.imports.index', ['status' => $option]) }}" @if ($filter === $option) aria-current="page" @endif
                        class="rounded-full border px-3 py-1 text-sm font-medium transition {{ $filter === $option ? 'border-blue-700 bg-blue-700 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                        {{ match ($option) {
                            'all' => __('All'),
                            'attention' => __('Needs attention'),
                            'running' => __('Started'),
                            'uploaded' => __('Waiting for the columns'),
                            'completed' => __('Completed'),
                            'skipped' => __('With skipped rows'),
                        } }}
                    </a>
                @endforeach
            </nav>

            @if ($imports->total() === 0)
                <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ __('No imports found.') }}
                </div>
            @else
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    @foreach ([__('File'), __('Imported by'), __('Status'), __('Handled'), __('Skipped'), __('Last activity')] as $heading)
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $heading }}</th>
                                    @endforeach
                                    <th scope="col" class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($imports as $import)
                                    @php($health = $import->health())
                                    <tr x-data>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            {{ $import->original_name }}
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $import->dataType->display_name }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">
                                            {{ $import->user?->name ?? __('Unknown') }}
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $import->user?->email }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            @include('admin.imports._badge', ['health' => $health])
                                            @if ($import->isQueued())
                                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('In the background') }}</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $import->processed_rows }} / {{ $import->total_rows }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $import->failed_rows }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600 dark:text-gray-300" title="{{ $import->updated_at->timezone($timezone ?? config('app.timezone'))->format('M j, Y H:i') }}">{{ $import->updated_at->diffForHumans() }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex justify-end gap-4">
                                                <a href="{{ route('admin.imports.show', $import) }}"
                                                    class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ __('View details') }}</a>
                                                @can('admin.import.manage')
                                                    @if ($import->needsAttention())
                                                        <form method="POST" action="{{ route('admin.imports.resume', $import) }}">
                                                            @csrf
                                                            <button type="submit" class="font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200">{{ __('Resume') }}</button>
                                                        </form>
                                                    @endif
                                                    @if ($health !== 'running')
                                                        <button type="button" x-on:click.prevent="$dispatch('open-modal', 'remove-import-{{ $import->id }}')"
                                                            class="font-semibold text-red-700 hover:text-red-900 dark:text-red-300 dark:hover:text-red-200">{{ __('Remove') }}</button>
                                                    @endif
                                                @endcan
                                            </div>
                                            @can('admin.import.manage')
                                                @if ($health !== 'running')
                                                    <x-confirm-dialog :name="'remove-import-'.$import->id"
                                                        :title="__('Remove this import?')"
                                                        :message="__('The import and its files are removed. Objects that were already created stay.')"
                                                        :action="route('admin.imports.destroy', $import)" method="DELETE"
                                                        :confirm="__('Remove')" />
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{ $imports->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
