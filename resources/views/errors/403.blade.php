<x-guest-layout>
    <div class="mx-auto max-w-lg py-12 text-center">
        <h1 class="text-4xl font-bold text-red-600">403</h1>

        <h2 class="mt-4 text-2xl font-semibold">
            {{ __('Access Denied') }}
        </h2>

        <p class="mt-4 text-gray-600">
            {{ __('You do not have permission to access this page.') }}
        </p>

        <div class="mt-6">
            <a href="{{ url()->previous() }}"
                class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                {{ __('Go back') }}
            </a>
        </div>
    </div>
</x-guest-layout>
