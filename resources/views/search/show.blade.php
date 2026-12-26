<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                    {{ $object['display_name'] }}
                    @if ($revealed)
                        <x-copy-button :text="$object['display_name']" :label="__('Name')" />
                    @endif
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    @if ($revealed)
                        {{ __('You claimed this object, so all its values are shown. Details of an object of type :type.', ['type' => $dataType->display_name]) }}
                    @else
                        {{ __('Details of an object of type :type. Hidden values stay masked.', ['type' => $dataType->display_name]) }}
                    @endif
                </p>
            </div>
            <a href="{{ route('search.index', ['data_type' => $dataType->id]) }}"
                class="inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                {{ __('Back to search') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 sm:px-6 lg:grid-cols-4 lg:items-start lg:px-8">

            <section aria-label="{{ __('Values') }}"
                class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800 lg:col-span-3">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    @foreach ($object['values'] as $value)
                        <div class="min-w-0">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                {{ $value['label'] }}
                            </dt>
                            <dd class="mt-0.5 flex items-start gap-1 break-words font-mono text-sm text-gray-900 dark:text-gray-100">
                                @if ($value['value'] !== null)
                                    <span class="min-w-0 break-all">{{ $value['value'] }}</span>
                                    @if ($revealed)
                                        <x-copy-button :text="$value['value']" :label="$value['label']" />
                                    @endif
                                @else
                                    <span class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section aria-labelledby="claim-heading"
                class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800 lg:col-span-1">
                <h3 id="claim-heading" class="text-base font-semibold text-gray-900 dark:text-white">
                    {{ __('Claim') }}
                </h3>

                @if ($claim === null)
                    @can('dataobject.claim')
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Claim this object when you use it for a test. It then no longer shows up in other people\'s search results. Both fields are optional.') }}
                    </p>

                    <form method="POST" action="{{ route('claims.store', $dataObject) }}" class="mt-4 flex flex-col gap-4">
                        @csrf
                        <div>
                            <label for="test_ids" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Test IDs') }}</label>
                            <input id="test_ids" name="test_ids" type="text" maxlength="255" value="{{ old('test_ids') }}"
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            @error('test_ids')
                                <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Reason') }}</label>
                            <textarea id="reason" name="reason" rows="3" maxlength="1000"
                                class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">{{ old('reason') }}</textarea>
                            @error('reason')
                                <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600">
                                {{ __('Claim this object') }}
                            </button>
                        </div>
                    </form>
                    @else
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('You do not have permission to claim objects.') }}</p>
                    @endcan
                @else
                    @php
                        $mine = $claim->user_id === auth()->id();
                    @endphp
                    <dl class="mt-3 grid gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-1">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Claimed by') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $mine ? __('You') : ($claim->user?->name ?? __('Unknown')) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Claimed on') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $claim->created_at->format('M j, Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Test IDs') }}</dt>
                            <dd class="mt-0.5 break-words text-gray-900 dark:text-gray-100">{{ $claim->test_ids ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Reason') }}</dt>
                            <dd class="mt-0.5 whitespace-pre-line break-words text-gray-900 dark:text-gray-100">{{ $claim->reason ?? '—' }}</dd>
                        </div>
                    </dl>

                    @php
                        $availableAt = $claim->releaseRequestAvailableAt();
                    @endphp
                    @if ($claim->release_requested_at)
                        <p class="mt-5 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-gray-900/40 dark:text-gray-300" role="status">
                            {{ __('Last unclaim request sent: :time', ['time' => $claim->release_requested_at->diffForHumans()]) }}
                            <time datetime="{{ $claim->release_requested_at->toIso8601String() }}" title="{{ $claim->release_requested_at->format('M j, Y H:i') }}" class="sr-only">{{ $claim->release_requested_at->format('M j, Y H:i') }}</time>
                            @if ($availableAt && ! $mine)
                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('Another request can be sent :time.', ['time' => $availableAt->diffForHumans()]) }}
                                </span>
                            @endif
                        </p>
                    @endif

                    @can('release', $claim)
                        <button type="button" x-data x-on:click.prevent="$dispatch('open-modal', 'confirm-unclaim')"
                            class="mt-5 inline-flex items-center justify-center rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-red-600">
                            {{ __('Unclaim') }}
                        </button>

                        <x-confirm-dialog name="confirm-unclaim"
                            :title="__('Unclaim this object?')"
                            :message="$mine
                                ? __('The object shows up in the search results again, and its values are masked for you.')
                                : __('The claim of :user is removed. The object shows up in the search results again.', ['user' => $claim->user?->name ?? __('Unknown')])"
                            :action="route('claims.destroy', $claim)" method="DELETE"
                            :confirm="__('Unclaim')" />
                    @endcan

                    @unless ($mine)
                        @php
                            $viaMail = \App\Actions\Claims\RequestClaimRelease::sendsMail();
                            $maskedName = \App\Support\ValueMasker::mask($dataObject->display_name) ?? '';
                            $mailto = [
                                'url' => route('claims.request-release', $dataObject),
                                'token' => csrf_token(),
                                'to' => $claim->user?->email,
                                'subject' => __(':name asks you to unclaim :object', ['name' => auth()->user()->name, 'object' => $maskedName]),
                                'body' => __('Hello :name,', ['name' => $claim->user?->name])."\n\n"
                                    .__(':requester (:email) would like to use an object you claimed in TestDataTool and asks you to unclaim it.', ['requester' => auth()->user()->name, 'email' => auth()->user()->email])."\n\n"
                                    .__('Object').': '.$maskedName.' ('.$dataType->display_name.')'."\n"
                                    .__('Unclaim it here when you are done with it:')."\n".route('search.show', $dataObject),
                                'failed' => __('The request could not be recorded. Try again.'),
                            ];
                        @endphp
                        <form method="POST" action="{{ route('claims.request-release', $dataObject) }}"
                            @unless ($viaMail)
                                x-data="mailtoRequest(@js($mailto))"
                                x-on:submit.prevent="send()"
                            @endunless
                            class="mt-5 flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                            @csrf
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                {{ __('Need this object? Ask :name by email to unclaim it.', ['name' => $claim->user?->name ?? __('the person who claimed it')]) }}
                                @unless ($viaMail)
                                    {{ __('The button opens your own mail program.') }}
                                @endunless
                            </p>
                            <div>
                                <label for="message" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Message (optional)') }}</label>
                                <textarea id="message" name="message" rows="2" maxlength="500" x-ref="message"
                                    class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-xs focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">{{ old('message') }}</textarea>
                                @error('message')
                                    <p class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                                @enderror
                                @unless ($viaMail)
                                    <p x-show="error" x-text="error" x-cloak class="mt-1.5 text-sm text-red-700 dark:text-red-300"></p>
                                @endunless
                            </div>
                            <div>
                                <button type="submit" @disabled($availableAt !== null)
                                    class="inline-flex items-center justify-center rounded-lg border border-blue-700 px-4 py-2.5 disabled:cursor-not-allowed disabled:opacity-50 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-blue-300 dark:text-blue-300 dark:hover:bg-gray-700">
                                    {{ __('Ask to unclaim') }}
                                </button>
                            </div>
                        </form>
                    @endunless
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
