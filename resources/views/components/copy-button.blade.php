@props(['text', 'label'])
{{-- Copies a value to the clipboard. Falls back to a hidden textarea where the clipboard API is unavailable (plain http). --}}
<button type="button"
    x-data="{ copied: false }"
    x-on:click="
        const text = @js($text);
        const done = () => { copied = true; setTimeout(() => copied = false, 1500); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            const area = document.createElement('textarea');
            area.value = text; area.style.position = 'fixed'; area.style.opacity = '0';
            document.body.appendChild(area); area.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            area.remove();
        }
    "
    title="{{ __('Copy :label', ['label' => $label]) }}"
    aria-label="{{ __('Copy :label', ['label' => $label]) }}"
    class="inline-flex shrink-0 items-center rounded p-1 text-gray-400 transition hover:text-gray-700 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:hover:text-gray-200">
    <svg x-show="! copied" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
    </svg>
    <svg x-show="copied" x-cloak class="h-4 w-4 text-green-600 dark:text-green-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
    </svg>
    <span class="sr-only" role="status" x-text="copied ? @js(__('Copied')) : ''"></span>
</button>
