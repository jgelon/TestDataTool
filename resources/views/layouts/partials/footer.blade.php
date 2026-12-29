<footer class="px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
    <span>{{ __('© :years jgelon and contributors', ['years' => now()->year > 2026 ? '2026–'.now()->year : '2026']) }}</span>
    {{-- Only for signed-in users: visitors need not know which release is running. --}}
    @auth
        <span aria-hidden="true">·</span>
        <span>{{ __('Version :version', ['version' => config('app.version')]) }}</span>
    @endauth
</footer>
