<x-admin-layout :title="__('Users and roles')">
    @include('access::tabs')

    <x-settings-card :title="$role->exists ? $role->name : __('New role')">
        <form method="POST" action="{{ $role->exists ? route('access.roles.update', $role) : route('access.roles.store') }}" class="space-y-6" x-data="{ all: @js((bool) old('all_permissions', $role->all_permissions)) }">
            @csrf
            @if ($role->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name', $role->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div class="lg:col-span-2">
                    <x-input-label for="description" :value="__('Description (optional)')" />
                    <x-text-input id="description" class="mt-1 block w-full" type="text" name="description" :value="old('description', $role->description)" />
                </div>
            </div>

            @unless ($role->isAdmin())
                <div>
                    <x-input-label for="address_pattern" :value="__('Addresses should match (optional)')" />
                    <x-text-input id="address_pattern" class="mt-1 block w-full font-mono text-[13px]" type="text" name="address_pattern" :value="old('address_pattern', $role->address_pattern)" autocapitalize="off" spellcheck="false" placeholder="^\d{2}[a-z]+@district\.org$" />
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('A regular expression, like on Email patterns. This page then lists anyone who doesn\'t fit: people with this role whose address doesn\'t match, and people whose address matches who don\'t have the role.') }}</p>
                    <x-input-error :messages="$errors->get('address_pattern')" class="mt-2" />
                </div>
            @endunless

            <label class="flex min-h-11 items-center gap-3 rounded-md border border-gray-200 dark:border-gray-700 px-3 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 dark:has-[:checked]:bg-indigo-950/40 md:w-fit md:pe-5">
                <input type="hidden" name="all_permissions" value="0">
                <input type="checkbox" name="all_permissions" value="1" x-model="all" @disabled($role->isAdmin()) class="rounded text-indigo-600 border-gray-300 dark:border-gray-700 dark:bg-gray-900 focus:ring-indigo-500 disabled:opacity-60">
                <span class="text-gray-900 dark:text-gray-100">{{ __('Every permission, including ones modules add later') }}</span>
            </label>

            <fieldset x-show="! all">
                <legend class="block font-medium text-sm text-gray-700 dark:text-gray-300">{{ __('What people with this role can do') }}</legend>
                <div class="mt-3 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
                    @php($checked = old('permissions', $granted))
                    @foreach ($groups as $module => $permissions)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $module }}</p>
                            <div class="mt-2 space-y-2">
                                @foreach ($permissions as $permission)
                                    <label class="flex min-h-11 items-center gap-3 rounded-md border border-gray-200 dark:border-gray-700 px-3 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 dark:has-[:checked]:bg-indigo-950/40">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->key }}" class="rounded text-indigo-600 border-gray-300 dark:border-gray-700 dark:bg-gray-900 focus:ring-indigo-500" @checked(in_array($permission->key, $checked, true))>
                                        <span class="text-gray-900 dark:text-gray-100">{{ $permission->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('permissions.*')" class="mt-2" />
            </fieldset>

            <div class="flex justify-end gap-3">
                <x-secondary-link :href="route('access.roles.index')">{{ __('Cancel') }}</x-secondary-link>
                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </div>
        </form>

        @if ($role->exists && ! $role->isAdmin())
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                <x-confirm :action="route('access.roles.destroy', $role)" method="DELETE" :message="__('Remove the :name role? People with it lose its permissions.', ['name' => $role->name])" :confirm="__('Remove role')" danger>
                    <x-slot name="trigger"><x-danger-button type="button">{{ __('Remove role') }}</x-danger-button></x-slot>
                </x-confirm>
            </div>
        @endif
    </x-settings-card>

    @if ($role->exists && $role->address_pattern && ! $role->isAdmin())
        <x-settings-card :title="__('Address check')">
            @if ($check['wrong']->isEmpty() && $check['missing']->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Everyone fits: everyone with :role has a matching address, and everyone with a matching address has :role.', ['role' => $role->name]) }}</p>
            @endif
            @foreach ([
                'wrong' => __('Have :role, but their address doesn\'t match (:count)', ['role' => $role->name, 'count' => $check['wrong']->count()]),
                'missing' => __('Address matches, but don\'t have :role (:count)', ['role' => $role->name, 'count' => $check['missing']->count()]),
            ] as $key => $heading)
                @if ($check[$key]->isNotEmpty())
                    <div class="text-sm">
                        <h4 class="font-medium text-gray-900 dark:text-gray-100">{{ $heading }}</h4>
                        <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($check[$key]->take(100) as $person)
                                <li class="min-w-0">
                                    <a href="{{ route('access.users.edit', $person) }}" class="flex min-h-11 flex-col justify-center rounded-md border border-gray-200 dark:border-gray-700 px-3 py-2 hover:border-indigo-500">
                                        <span class="font-medium text-gray-900 dark:text-gray-100">{{ $person->name }}</span>
                                        <span class="break-all text-gray-600 dark:text-gray-400">{{ $person->email }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($check[$key]->count() > 100)
                            <p class="mt-2 text-gray-600 dark:text-gray-400">{{ __('And :count more.', ['count' => number_format($check[$key]->count() - 100)]) }}</p>
                        @endif
                    </div>
                @endif
            @endforeach
        </x-settings-card>
    @endif
</x-admin-layout>
