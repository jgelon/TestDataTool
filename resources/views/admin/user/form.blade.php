<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-900 dark:text-white">
                {{ $user ? __('Edit user') : __('Create a user') }}
                @if ($user)
                    : {{ $user->name }}
                @endif
            </h2>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('users.index') }}"
               class="inline-flex w-fit items-center gap-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:text-blue-300 dark:hover:text-blue-200">
                <span aria-hidden="true">&larr;</span>
                {{ __('Back to users') }}
            </a>

            @if ($errors->any())
                <div role="alert"
                     class="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <h3 class="font-semibold">{{ __('Please review the following fields:') }}</h3>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $isOwnAccount = $user !== null && $user->is(auth()->user());
                $selectedRoles = (array) old(
                    'roles',
                    $user ? $user->roles->pluck('name')->all() : [],
                );
            @endphp

            <form method="POST"
                  action="{{ $user ? route('users.update', $user) : route('users.store') }}"
                  class="flex flex-col gap-6"
                  autocomplete="off">
                @csrf
                @if ($user)
                    @method('PUT')
                @endif

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ __('User details') }}
                    </h3>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Name') }}
                            </label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" maxlength="255"
                                   required
                                   class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Email') }}
                            </label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" maxlength="255"
                                   required
                                   class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Password') }}
                            </label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   @required(! $user)
                                   class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            @if ($user)
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                    {{ __('Leave blank to keep the current password.') }}
                                    @unless ($isOwnAccount)
                                        {{ __('A new password signs this user out. Their API tokens keep working.') }}
                                    @endunless
                                </p>
                            @endif
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('Confirm Password') }}
                            </label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password"
                                   @required(! $user)
                                   class="mt-2 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                    <div class="mb-5">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ __('Roles') }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            @if ($isOwnAccount)
                                {{ __('You cannot change your own roles.') }}
                            @else
                                {{ __('Select the roles assigned to this user.') }}
                            @endif
                        </p>
                    </div>

                    @if ($roles->isNotEmpty())
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach ($roles as $role)
                                <li>
                                    <label for="role-{{ $role->id }}"
                                           class="inline-flex cursor-pointer items-center gap-3 text-sm text-gray-700 dark:text-gray-200">
                                        <input id="role-{{ $role->id }}" name="roles[]"
                                               type="checkbox" value="{{ $role->name }}"
                                               @checked(in_array($role->name, $selectedRoles, true))
                                               @disabled($isOwnAccount)
                                               class="h-4 w-4 rounded border-gray-300 text-blue-700 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900">
                                        {{ $role->name }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ __('No roles are available.') }}
                        </p>
                    @endif
                </section>

                <div class="flex flex-wrap justify-end gap-3">
                    <a href="{{ route('users.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                        {{ $user ? __('Save changes') : __('Create user') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
