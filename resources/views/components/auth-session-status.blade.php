@props([
    'status' => null,
    'error' => null,
    'validationError' => null,
])

@php
    $messages = [
        'profile-updated' => __('Your profile has been updated.'),
        'password-updated' => __('Your password has been updated.'),
        'verification-link-sent' => __('A new verification link has been sent to your email address.'),
    ];
    $isError = filled($error) || filled($validationError);
    $message = $error ?: ($validationError ?: $status);
    $message = is_string($message) ? ($messages[$message] ?? $message) : $message;
    $toastClasses = $isError
        ? 'border-red-200 bg-white text-red-900 dark:border-red-800 dark:bg-gray-800 dark:text-red-200'
        : 'border-green-200 bg-white text-green-900 dark:border-green-800 dark:bg-gray-800 dark:text-green-200';
@endphp

@if (filled($message))
    <div x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible"
        x-transition x-cloak
        {{ $attributes->merge([
            'class' => "fixed left-4 right-4 top-4 z-50 flex items-start gap-3 rounded-xl border p-4 shadow-lg sm:left-auto sm:w-full sm:max-w-sm {$toastClasses}",
        ]) }}
        role="{{ $isError ? 'alert' : 'status' }}" aria-live="{{ $isError ? 'assertive' : 'polite' }}"
        aria-atomic="true">
        @if ($isError)
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-300" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path stroke-linecap="round" d="M12 8v4m0 4h.01" />
            </svg>
        @else
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600 dark:text-green-300" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9" />
            </svg>
        @endif

        <p class="grow pt-0.5 text-sm font-medium">{{ $message }}</p>

        <button type="button" @click="visible = false" aria-label="{{ __('Dismiss notification') }}"
            class="-mr-1 -mt-1 rounded-md p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-current dark:hover:bg-white/10">
            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="m18 6-12 12M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
