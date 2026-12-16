@props([
    'name',
    'title',
    'message' => null,
    'action' => null,
    'method' => 'POST',
    'confirm' => null,
    // Id of a form elsewhere on the page that the confirm button submits (instead of $action).
    'form' => null,
])

{{-- A confirmation in our own dialog, instead of the browser's confirm() box. Open it with $dispatch('open-modal', name). --}}
<x-modal :name="$name" :show="false" max-width="md" focusable>
    @php($tag = $action ? 'form' : 'div')
    <{{ $tag }} @if ($action) method="POST" action="{{ $action }}" @endif class="p-6">
        @if ($action)
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
        @endif

        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>

        @if ($message)
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $message }}</p>
        @endif

        {{ $slot }}

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button type="button" x-on:click="$dispatch('close')">
                {{ __('Cancel') }}
            </x-secondary-button>
            <x-danger-button type="submit" @if ($form) form="{{ $form }}" @endif>
                {{ $confirm ?? __('Confirm') }}
            </x-danger-button>
        </div>
    </{{ $tag }}>
</x-modal>
