<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-950">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Overview')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate.hover>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Quotations')" class="grid">
                    <flux:sidebar.item
                        icon="document-plus"
                        :href="route('quotations.create')"
                        :current="request()->routeIs('quotations.create')"
                        wire:navigate.hover
                    >
                        {{ __('Create Quotation') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="document-text"
                        :href="route('quotations.index')"
                        :current="request()->routeIs('quotations.index', 'quotations.show', 'quotations.edit')"
                        wire:navigate.hover
                    >
                        {{ __('All Quotations') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Directory')" class="grid">
                    <flux:sidebar.item
                        icon="users"
                        :href="route('customers.index')"
                        :current="request()->routeIs('customers.*')"
                        wire:navigate.hover
                    >
                        {{ __('Customers') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="cube"
                        :href="route('products.index')"
                        :current="request()->routeIs('products.*')"
                        wire:navigate.hover
                    >
                        {{ __('Product Catalogue') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('System')" class="grid">
                    @can('manage-users')
                        <flux:sidebar.item
                            icon="user-group"
                            :href="route('users.index')"
                            :current="request()->routeIs('users.*')"
                            wire:navigate.hover
                        >
                            {{ __('Users') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('manage-settings')
                        <flux:sidebar.item
                            icon="building-office-2"
                            :href="route('company.settings')"
                            :current="request()->routeIs('company.settings')"
                            wire:navigate.hover
                        >
                            {{ __('Company Settings') }}
                        </flux:sidebar.item>
                    @endcan

                    <flux:sidebar.item
                        icon="cog"
                        :href="route('profile.edit')"
                        :current="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')"
                        wire:navigate.hover
                    >
                        {{ __('Settings') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile Header & User Menu -->
        <flux:header class="border-b border-slate-200 bg-white lg:hidden dark:border-zinc-700 dark:bg-zinc-950">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
