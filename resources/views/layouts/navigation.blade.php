<nav x-data="{ open: false }" class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    @php
        $generatorMenuItems = Auth::check() && Auth::user()->canAny(['generators.read', 'generators.create'])
            ? app(\App\Support\GeneratorRegistry::class)->all()
            : [];

        $navigationLinks = Auth::check()
            ? array_filter([
                ['label' => __('Dashboard'), 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
                Auth::user()->can('dataobject.search')
                    ? ['label' => __('Search Data'), 'url' => route('search.index'), 'active' => request()->routeIs('search.index', 'search.results', 'search.show')]
                    : null,
                ['label' => __('My data'), 'url' => route('my-data.index'), 'active' => request()->routeIs('my-data.*')],
            ])
            : (request()->routeIs('home')
                ? [
                    ['label' => __('How it works'), 'url' => '#how-it-works', 'active' => false],
                    ['label' => __('Platform statistics'), 'url' => '#statistics', 'active' => false],
                ]
                : []);

        $accountLinks = Auth::check()
            ? [
                ['label' => __('Profile'), 'url' => route('profile.edit'), 'primary' => false],
                ['label' => __('API tokens'), 'url' => route('api-tokens.index'), 'primary' => false],
            ]
            : array_filter([
                ['label' => __('Sign in'), 'url' => route('login'), 'primary' => false],
                config('auth.user_source') === 'local' && config('auth.registration')
                    ? ['label' => __('Register'), 'url' => route('register'), 'primary' => true]
                    : null,
            ]);

        $logoutUrl = route('logout');
        $currentLocale = app()->getLocale();
        $currentLanguageLabel = $currentLocale === 'nl' ? 'Nederlands' : 'English';
    @endphp

    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ Auth::check() ? route('dashboard') : route('home') }}">
                        <x-application-logo class="block h-9 w-auto" />
                    </a>
                </div>

                <!-- Navigation Links -->
                @if ($navigationLinks !== [])
                    <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                        @foreach ($navigationLinks as $link)
                            <x-nav-link :href="$link['url']" :active="$link['active']">
                                {{ $link['label'] }}
                            </x-nav-link>
                        @endforeach

                        @canany(['generators.read', 'generators.create'])
                            <div class="flex items-center">
                                <x-dropdown align="left" width="48">
                                    <x-slot name="trigger">
                                        <button type="button"
                                                aria-haspopup="true"
                                                :aria-expanded="open"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-hidden transition ease-in-out duration-150">
                                            {{ __('Generators') }}
                                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </x-slot>

                                    <x-slot name="content">
                                        @can('generators.read')
                                            <x-dropdown-link :href="route('generators.index')">
                                                {{ __('All generators') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @foreach ($generatorMenuItems as $generator)
                                            <x-dropdown-link :href="route('generators.show', ['generator' => $generator->key()])">
                                                {{ $generator->name() }}
                                            </x-dropdown-link>
                                        @endforeach
                                    </x-slot>
                                </x-dropdown>
                            </div>
                        @endcanany

                        @canany(['user.read', 'role.read', 'datatype.read', 'dataobject.read', 'audit.read', 'admin.claim.read', 'admin.import.read'])
                            <div class="flex items-center">
                                <x-dropdown align="left" width="48">
                                    <x-slot name="trigger">
                                        <button type="button"
                                                aria-haspopup="true"
                                                :aria-expanded="open"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-hidden transition ease-in-out duration-150">
                                            {{ __('Administration') }}
                                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </x-slot>

                                    <x-slot name="content">
                                        @can('user.read')
                                            <x-dropdown-link :href="route('users.index')">
                                                {{ __('Users') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('role.read')
                                            <x-dropdown-link :href="route('roles.index')">
                                                {{ __('Roles') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('datatype.read')
                                            <x-dropdown-link :href="route('datatypes.index')">
                                                {{ __('Data Types') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('dataobject.read')
                                            <x-dropdown-link :href="route('dataobjects.index')">
                                                {{ __('Data Objects') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('admin.claim.read')
                                            <x-dropdown-link :href="route('admin.claims.index')">
                                                {{ __('Claims') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('admin.import.read')
                                            <x-dropdown-link :href="route('admin.imports.index')">
                                                {{ __('Imports') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('audit.read')
                                            <x-dropdown-link :href="route('audit.index')">
                                                {{ __('Audit log') }}
                                            </x-dropdown-link>
                                        @endcan

                                        @can('viewApiDocs')
                                            <x-dropdown-link :href="route('api-docs.index')">
                                                {{ __('API documentation') }}
                                            </x-dropdown-link>
                                        @endcan
                                    </x-slot>
                                </x-dropdown>
                            </div>
                        @endcanany
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <div x-data="{ isOpen: false }" class="relative">
                    <button type="button"
                            @click="isOpen = ! isOpen"
                            @keydown.escape.window="isOpen = false"
                            :aria-expanded="isOpen"
                            aria-haspopup="true"
                            aria-label="{{ __('Language') }}: {{ $currentLanguageLabel }}"
                            class="inline-flex items-center gap-2 rounded-md px-2.5 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white">
                        <x-icons.flag :locale="$currentLocale" aria-hidden="true" class="h-3.5 w-5 shrink-0 rounded-sm shadow-xs" />
                        <span class="text-xs font-semibold uppercase">{{ $currentLocale }}</span>
                    </button>

                    <div x-cloak
                         x-show="isOpen"
                         @click.outside="isOpen = false"
                         class="absolute right-0 z-50 mt-2 w-48 rounded-lg border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                        <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Language') }}
                        </p>

                        <form method="POST" action="{{ route('language.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <button type="submit"
                                    aria-pressed="{{ $currentLocale === 'en' ? 'true' : 'false' }}"
                                    class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                <x-icons.flag locale="en" aria-hidden="true" class="h-3.5 w-5 shrink-0 rounded-sm shadow-xs" />
                                <span>English</span>
                                @if ($currentLocale === 'en')
                                    <svg aria-hidden="true" class="ml-auto h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                                    </svg>
                                @endif
                            </button>
                        </form>

                        <form method="POST" action="{{ route('language.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="nl">
                            <button type="submit"
                                    aria-pressed="{{ $currentLocale === 'nl' ? 'true' : 'false' }}"
                                    class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                <x-icons.flag locale="nl" aria-hidden="true" class="h-3.5 w-5 shrink-0 rounded-sm shadow-xs" />
                                <span>Nederlands</span>
                                @if ($currentLocale === 'nl')
                                    <svg aria-hidden="true" class="ml-auto h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                                    </svg>
                                @endif
                            </button>
                        </form>
                    </div>
                </div>

                <div x-data="themeSwitcher(@js(['light' => __('Light'), 'dark' => __('Dark'), 'system' => __('System')]))" class="relative">
                    <button type="button"
                            @click="isOpen = ! isOpen"
                            @keydown.escape.window="isOpen = false"
                            :aria-expanded="isOpen"
                            :aria-label="@js(__('Appearance')) + ': ' + currentThemeLabel()"
                            aria-haspopup="true"
                            class="inline-flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white">
                        <x-icons.sun x-cloak x-show="theme === 'light'" aria-hidden="true" class="h-4 w-4" />
                        <x-icons.moon x-cloak x-show="theme === 'dark'" aria-hidden="true" class="h-4 w-4" />
                        <x-icons.monitor x-cloak x-show="theme === 'system'" aria-hidden="true" class="h-4 w-4" />
                        <span class="hidden sm:inline" x-text="currentThemeLabel()"></span>
                    </button>

                    <div x-cloak
                         x-show="isOpen"
                         @click.outside="isOpen = false"
                         class="absolute right-0 z-50 mt-2 w-52 rounded-lg border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                        <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ __('Appearance') }}
                        </p>

                        <button type="button"
                                @click="setTheme('light')"
                                :aria-pressed="theme === 'light'"
                                class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            <x-icons.sun aria-hidden="true" class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            <span>{{ __('Light') }}</span>
                            <svg x-show="theme === 'light'" aria-hidden="true" class="ml-auto h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                            </svg>
                        </button>

                        <button type="button"
                                @click="setTheme('dark')"
                                :aria-pressed="theme === 'dark'"
                                class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            <x-icons.moon aria-hidden="true" class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            <span>{{ __('Dark') }}</span>
                            <svg x-show="theme === 'dark'" aria-hidden="true" class="ml-auto h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                            </svg>
                        </button>

                        <button type="button"
                                @click="setTheme('system')"
                                :aria-pressed="theme === 'system'"
                                class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-700 transition hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            <x-icons.monitor aria-hidden="true" class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            <span>{{ __('System') }}</span>
                            <svg x-show="theme === 'system'" aria-hidden="true" class="ml-auto h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                            </svg>
                        </button>
                    </div>
                </div>

                @auth
                    <!-- Settings Dropdown -->
                    <div class="hidden sm:flex sm:items-center sm:ms-2">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-hidden transition ease-in-out duration-150">
                                    <div>{{ Auth::user()->name }}</div>

                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                @foreach ($accountLinks as $link)
                                    <x-dropdown-link :href="$link['url']">
                                        {{ $link['label'] }}
                                    </x-dropdown-link>
                                @endforeach

                                <!-- Authentication -->
                                <form method="POST" action="{{ $logoutUrl }}">
                                    @csrf

                                    <x-dropdown-link :href="$logoutUrl"
                                            onclick="event.preventDefault();
                                                        this.closest('form').submit();">
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @else
                    <div class="hidden items-center gap-3 sm:flex">
                        @foreach ($accountLinks as $link)
                            <a href="{{ $link['url'] }}"
                               class="{{ $link['primary'] ? 'rounded-md bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800' : 'rounded-md px-3 py-2 text-sm font-medium text-gray-600 transition hover:text-gray-900 dark:text-gray-300 dark:hover:text-white' }}">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endauth

                <!-- Hamburger -->
                <div class="-me-2 flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-hidden focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        @if ($navigationLinks !== [])
            <div class="pt-2 pb-3 space-y-1">
                @foreach ($navigationLinks as $link)
                    <x-responsive-nav-link :href="$link['url']" :active="$link['active']">
                        {{ $link['label'] }}
                    </x-responsive-nav-link>
                @endforeach
            </div>
        @endif

        @canany(['generators.read', 'generators.create'])
            <div class="pt-2 pb-3 space-y-1">
                <p class="px-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ __('Generators') }}
                </p>

                @can('generators.read')
                    <x-responsive-nav-link :href="route('generators.index')" :active="request()->routeIs('generators.index')">
                        {{ __('All generators') }}
                    </x-responsive-nav-link>
                @endcan

                @foreach ($generatorMenuItems as $generator)
                    <x-responsive-nav-link :href="route('generators.show', ['generator' => $generator->key()])"
                                           :active="request()->routeIs('generators.show') && request()->route('generator') === $generator->key()">
                        {{ $generator->name() }}
                    </x-responsive-nav-link>
                @endforeach
            </div>
        @endcanany

        @canany(['user.read', 'role.read', 'datatype.read', 'dataobject.read', 'audit.read', 'admin.claim.read', 'admin.import.read'])
            <div class="pt-2 pb-3 space-y-1">
                <p class="px-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ __('Administration') }}
                </p>

                @can('user.read')
                    <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                        {{ __('Users') }}
                    </x-responsive-nav-link>
                @endcan

                @can('role.read')
                    <x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                        {{ __('Roles') }}
                    </x-responsive-nav-link>
                @endcan

                @can('datatype.read')
                    <x-responsive-nav-link :href="route('datatypes.index')" :active="request()->routeIs('datatypes.*')">
                        {{ __('Data Types') }}
                    </x-responsive-nav-link>
                @endcan

                @can('dataobject.read')
                    <x-responsive-nav-link :href="route('dataobjects.index')" :active="request()->routeIs('dataobjects.*')">
                        {{ __('Data Objects') }}
                    </x-responsive-nav-link>
                @endcan

                @can('admin.claim.read')
                    <x-responsive-nav-link :href="route('admin.claims.index')" :active="request()->routeIs('admin.claims.*')">
                        {{ __('Claims') }}
                    </x-responsive-nav-link>
                @endcan

                @can('admin.import.read')
                    <x-responsive-nav-link :href="route('admin.imports.index')" :active="request()->routeIs('admin.imports.*')">
                        {{ __('Imports') }}
                    </x-responsive-nav-link>
                @endcan

                @can('audit.read')
                    <x-responsive-nav-link :href="route('audit.index')" :active="request()->routeIs('audit.*')">
                        {{ __('Audit log') }}
                    </x-responsive-nav-link>
                @endcan

                @can('viewApiDocs')
                    <x-responsive-nav-link :href="route('api-docs.index')" :active="request()->routeIs('api-docs.*')">
                        {{ __('API documentation') }}
                    </x-responsive-nav-link>
                @endcan
            </div>
        @endcanany

        @auth
            <!-- Responsive Settings Options -->
            <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
                <div class="px-4">
                    <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    @foreach ($accountLinks as $link)
                        <x-responsive-nav-link :href="$link['url']">
                            {{ $link['label'] }}
                        </x-responsive-nav-link>
                    @endforeach
                    <form method="POST" action="{{ $logoutUrl }}">
                        @csrf

                        <x-responsive-nav-link :href="$logoutUrl"
                                onclick="event.preventDefault();
                                            this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-2 pb-3 space-y-1">
                @foreach ($accountLinks as $link)
                    <x-responsive-nav-link :href="$link['url']">
                        {{ $link['label'] }}
                    </x-responsive-nav-link>
                @endforeach
            </div>
        @endauth
    </div>
</nav>
