<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        {{ __('This is a secure area. Please verify your identity with :provider before continuing.', ['provider' => config('oidc.label')]) }}
    </div>

    <x-input-error :messages="$errors->get('oidc')" class="mb-4" />

    <a href="{{ route('oidc.reauthenticate') }}"
       class="inline-flex w-full items-center justify-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition duration-150 ease-in-out hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-gray-900 dark:bg-gray-200 dark:text-gray-800 dark:hover:bg-white dark:focus:bg-white dark:focus:ring-offset-gray-800 dark:active:bg-gray-300">
        {{ __('Continue with :provider', ['provider' => config('oidc.label')]) }}
    </a>
</x-guest-layout>
