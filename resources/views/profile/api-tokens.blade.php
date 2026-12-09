<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('API tokens') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div role="status"
                    class="mx-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200 sm:mx-0">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('new_token'))
                <div role="status"
                    class="mx-4 rounded-lg border border-blue-200 bg-blue-50 p-4 sm:mx-0 sm:p-6 dark:border-blue-900 dark:bg-blue-950/40"
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText($refs.token.value);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            } catch (error) {
                                $refs.token.select();
                            }
                        },
                    }">
                    <h3 class="text-base font-semibold text-blue-900 dark:text-blue-100">
                        {{ __('Your new token ":name"', ['name' => session('new_token_name')]) }}
                    </h3>
                    <p class="mt-1 text-sm text-blue-900 dark:text-blue-200">
                        {{ __('Copy it now. For your security it is not stored and cannot be shown again.') }}
                    </p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                        <input type="text" readonly x-ref="token" value="{{ session('new_token') }}"
                            aria-label="{{ __('New token') }}" @focus="$el.select()"
                            class="block w-full rounded-md border-gray-300 bg-white font-mono text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                        <button type="button" @click="copy()"
                            class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                            <span x-show="! copied">{{ __('Copy') }}</span>
                            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <section class="max-w-xl">
                    <header>
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Create a token') }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('A personal access token lets a script or application use the API as you. It never gives more access than you have yourself.') }}
                        </p>
                    </header>

                    <form method="post" action="{{ route('api-tokens.store') }}" class="mt-6 space-y-6">
                        @csrf

                        <div>
                            <x-input-label for="token_name" :value="__('Name')" />
                            <x-text-input id="token_name" name="name" type="text" class="mt-1 block w-full"
                                :value="old('name')" maxlength="100" required
                                :placeholder="__('For example: Reporting script')" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <fieldset>
                            <legend class="block font-medium text-sm text-gray-700 dark:text-gray-300">
                                {{ __('Access') }}
                            </legend>
                            <div class="mt-2 space-y-3">
                                @foreach ($scopes as $scope)
                                    <label class="flex items-start gap-3">
                                        <input type="radio" name="scope" value="{{ $scope->value }}"
                                            @checked(old('scope', 'read') === $scope->value)
                                            class="mt-1 border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900">
                                        <span>
                                            <span class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ $scope->label() }}</span>
                                            <span class="block text-sm text-gray-600 dark:text-gray-400">{{ $scope->description() }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('scope')" class="mt-2" />
                        </fieldset>

                        <div>
                            <x-input-label for="token_expires_in" :value="__('Expires after')" />
                            <select id="token_expires_in" name="expires_in"
                                class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                @foreach ($expiryOptions as $days)
                                    <option value="{{ $days }}" @selected((int) old('expires_in', $defaultExpiry) === $days)>
                                        {{ trans_choice('{1} :count day|[2,*] :count days', $days) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('expires_in')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Create token') }}</x-primary-button>
                        </div>
                    </form>
                </section>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <section>
                    <header>
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Your tokens') }}
                        </h2>
                    </header>

                    @forelse ($tokens as $token)
                        @if ($loop->first)
                            <ul class="mt-6 divide-y divide-gray-200 dark:divide-gray-700">
                        @endif

                        <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $token->name }}</span>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                        {{ $token->scope->label() }}
                                    </span>
                                    @if ($token->isExpired())
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800 dark:bg-red-900/50 dark:text-red-200">
                                            {{ __('Expired') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    {{ $token->isExpired() ? __('Expired on :date', ['date' => $token->expires_at->format('Y-m-d')]) : __('Expires on :date', ['date' => $token->expires_at->format('Y-m-d')]) }}
                                    &middot;
                                    {{ $token->last_used_at ? __('Last used :time', ['time' => $token->last_used_at->diffForHumans()]) : __('Never used') }}
                                    &middot;
                                    {{ __('Created :date', ['date' => $token->created_at->format('Y-m-d')]) }}
                                </p>
                            </div>

                            <form method="post" action="{{ route('api-tokens.destroy', $token->id) }}"
                                x-data @submit="if (! confirm($el.dataset.confirm)) $event.preventDefault()"
                                data-confirm="{{ __('Revoke this token? Applications that use it will stop working.') }}">
                                @csrf
                                @method('delete')
                                <x-danger-button>{{ __('Revoke') }}</x-danger-button>
                            </form>
                        </li>

                        @if ($loop->last)
                            </ul>
                        @endif
                    @empty
                        <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                            {{ __('You have not created any tokens yet.') }}
                        </p>
                    @endforelse
                </section>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <section class="max-w-3xl">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('Using a token') }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ __('Send the token in the Authorization header of every request. Tokens in the URL are not accepted.') }}
                    </p>
                    <pre class="mt-4 overflow-x-auto rounded-md bg-gray-900 p-4 text-sm text-gray-100"><code>curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     {{ url('/api/v1/datatypes') }}</code></pre>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
