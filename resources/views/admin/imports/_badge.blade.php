@php
    $styles = [
        'uploaded' => ['bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200', __('Waiting for the columns')],
        'running' => ['bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200', __('Running')],
        'stalled' => ['bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200', __('Stalled')],
        'failed' => ['bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200', __('Failed')],
        'completed' => ['bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200', __('Completed')],
    ];
    [$class, $label] = $styles[$health] ?? $styles['running'];
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $class }}">{{ $label }}</span>
