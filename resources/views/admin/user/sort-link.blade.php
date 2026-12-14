@php
    $active = $sort === $key;
    // The first click on a column sorts ascending, the next one reverses it. Dates start with the newest.
    $next = $active ? ($direction === 'asc' ? 'desc' : 'asc') : ($key === 'name' ? 'asc' : 'desc');
@endphp
<a href="{{ route('users.index', ['sort' => $key, 'direction' => $next]) }}"
    title="{{ __('Sort by :column', ['column' => $label]) }}"
    class="inline-flex items-center gap-1 uppercase tracking-wide hover:text-gray-900 dark:hover:text-white {{ $active ? 'text-gray-900 dark:text-white' : '' }}">
    {{ $label }}
    @if ($active)
        <span aria-hidden="true">{{ $direction === 'asc' ? '↑' : '↓' }}</span>
    @endif
</a>
