<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="light dark">

        <title>{{ config('app.name', 'TestDataTool') }}</title>

        @include('layouts.partials.theme-preference')
        @include('layouts.partials.favicon')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <x-auth-session-status :status="session('status', session('success'))" :error="session('error')"
            :validation-error="$errors->first() ?: $errors->getBag('updatePassword')->first()" />

        <div class="flex min-h-screen flex-col bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow-sm">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400">
                <span>{{ __('© :years jgelon and contributors', ['years' => now()->year > 2026 ? '2026–'.now()->year : '2026']) }}</span>
                {{-- Only for signed-in users: visitors need not know which release is running. --}}
                @auth
                    <span aria-hidden="true">·</span>
                    <span>{{ __('Version :version', ['version' => config('app.version')]) }}</span>
                @endauth
            </footer>
        </div>
    </body>
</html>
