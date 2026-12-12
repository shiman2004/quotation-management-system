<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Customers') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Manage customer contact records for your quotations.') }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('customers.create')" wire:navigate>
            {{ __('Add Customer') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="w-full sm:max-w-sm">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                type="search"
                :placeholder="__('Search by name, company, phone, or email...')"
                clearable
            />
        </div>

        <flux:text class="text-sm">
            {{ trans_choice(':count customer|:count customers', $customers->total(), ['count' => $customers->total()]) }}
        </flux:text>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        @if ($customers->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon icon="users" class="size-6" />
                </div>

                @if (trim($search) !== '')
                    <flux:heading size="md" class="mt-4">{{ __('No matching customers') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('No customers matched ":term". Try a different search term or clear the filter.', ['term' => $search]) }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="outline" wire:click="$set('search', '')">
                            {{ __('Clear search') }}
                        </flux:button>
                    </div>
                @else
                    <flux:heading size="md" class="mt-4">{{ __('No customers yet') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('Add your first customer to start building quotations quickly.') }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="primary" icon="plus" :href="route('customers.create')" wire:navigate>
                            {{ __('Add Customer') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Customer') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Phone') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Email') }}</th>
                            <th scope="col" class="hidden px-5 py-3.5 text-start md:table-cell">{{ __('Address') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                        @foreach ($customers as $customer)
                            <tr wire:key="customer-{{ $customer->id }}" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-zinc-800/80">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-900 dark:text-white">
                                        {{ $customer->name }}
                                    </div>
                                    @if (filled($customer->company_name))
                                        <div class="text-xs text-slate-500 dark:text-zinc-400">
                                            {{ $customer->company_name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                    {{ $customer->phone }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                    {{ $customer->email ?: '—' }}
                                </td>
                                <td class="hidden max-w-xs truncate px-5 py-3.5 text-slate-600 md:table-cell dark:text-zinc-400">
                                    {{ $customer->address ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-end">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="viewCustomer({{ $customer->id }})"
                                            :aria-label="__('View :name', ['name' => $customer->name])"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil-square"
                                            :href="route('customers.edit', $customer)"
                                            wire:navigate
                                            :aria-label="__('Edit :name', ['name' => $customer->name])"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                            wire:click="deleteCustomer({{ $customer->id }})"
                                            wire:confirm="{{ __('Delete :name? Existing quotations will keep their customer snapshot.', ['name' => $customer->name]) }}"
                                            :aria-label="__('Delete :name', ['name' => $customer->name])"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5 dark:border-zinc-700">
                    {{ $customers->links() }}
                </div>
            @endif
        @endif
    </div>

    <flux:modal wire:model.self="showViewModal" class="w-full max-w-lg">
        @if ($viewingCustomer)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ $viewingCustomer->name }}</flux:heading>
                    @if (filled($viewingCustomer->company_name))
                        <flux:text class="mt-0.5">{{ $viewingCustomer->company_name }}</flux:text>
                    @endif
                </div>

                <flux:separator />

                <dl class="space-y-3 text-sm">
                    <div class="flex items-start gap-3">
                        <flux:icon icon="phone" class="mt-0.5 size-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Phone') }}</dt>
                            <dd class="mt-0.5 text-slate-900 dark:text-white">{{ $viewingCustomer->phone }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <flux:icon icon="envelope" class="mt-0.5 size-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Email') }}</dt>
                            <dd class="mt-0.5 text-slate-900 dark:text-white">{{ $viewingCustomer->email ?: '—' }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <flux:icon icon="map-pin" class="mt-0.5 size-4 shrink-0 text-slate-400" />
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Address') }}</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-900 dark:text-white">{{ $viewingCustomer->address ?: '—' }}</dd>
                        </div>
                    </div>
                </dl>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="outline" wire:click="closeViewModal">
                        {{ __('Close') }}
                    </flux:button>
                    <flux:button variant="primary" icon="pencil-square" :href="route('customers.edit', $viewingCustomer)" wire:navigate>
                        {{ __('Edit') }}
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
