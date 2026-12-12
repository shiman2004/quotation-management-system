<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Users') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Create and manage staff user accounts. Both Admin and Staff have full access to quotations, customers, products, and company settings.') }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="user-plus" wire:click="openCreateModal" data-test="open-add-staff-button">
            {{ __('Add Staff') }}
        </flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('User') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('Role') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('Status') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('Added') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-zinc-800/80">
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500 dark:text-zinc-400">{{ $user->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($user->isAdmin())
                                    <flux:badge color="blue" size="sm">{{ $user->role->label() }}</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">{{ $user->role->label() }}</flux:badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($user->is_active)
                                    <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                                @else
                                    <flux:badge color="red" size="sm">{{ __('Inactive') }}</flux:badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600 dark:text-zinc-400">
                                {{ $user->created_at?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end">
                                @if (! $user->isAdmin() && $user->id !== auth()->id())
                                    <flux:button
                                        size="sm"
                                        variant="outline"
                                        wire:click="toggleActive({{ $user->id }})"
                                    >
                                        {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                    </flux:button>
                                @else
                                    <span class="text-xs text-slate-400 dark:text-zinc-500">{{ __('Protected') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add Staff Modal --}}
    <flux:modal wire:model.self="showCreateModal" class="w-full max-w-md">
        <form wire:submit="createStaff" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Add Staff User') }}</flux:heading>
                <flux:text class="mt-1 text-sm">
                    {{ __('Create a new staff login. Staff users can access all modules except user management.') }}
                </flux:text>
            </div>

            <flux:input
                wire:model="name"
                :label="__('Full name')"
                type="text"
                required
                autofocus
            />

            <flux:input
                wire:model="email"
                :label="__('Email address')"
                type="email"
                required
                placeholder="staff@company.com"
            />

            <flux:input
                wire:model="password"
                :label="__('Password')"
                type="password"
                required
                viewable
            />

            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                viewable
            />

            <div class="flex items-center justify-end gap-2 pt-2">
                <flux:button type="button" variant="outline" wire:click="$set('showCreateModal', false)">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" data-test="create-staff-button">
                    {{ __('Create Staff') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
