<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('All Quotations') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Search, filter, update statuses, and download quotation PDFs.') }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('quotations.create')" wire:navigate>
            {{ __('Create Quotation') }}
        </flux:button>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    type="search"
                    :placeholder="__('Search number, customer, company, phone...')"
                    clearable
                />
            </div>

            <div class="md:col-span-3">
                <flux:select wire:model.live="statusFilter" :aria-label="__('Filter by status')">
                    <flux:select.option value="all">{{ __('All statuses') }}</flux:select.option>
                    @foreach ($statuses as $statusOption)
                        <flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="md:col-span-2">
                <flux:input
                    wire:model.live="dateFrom"
                    type="date"
                    :aria-label="__('From date')"
                    title="{{ __('From date') }}"
                />
            </div>

            <div class="md:col-span-2">
                <flux:input
                    wire:model.live="dateTo"
                    type="date"
                    :aria-label="__('To date')"
                    title="{{ __('To date') }}"
                />
            </div>

            <div class="flex items-center justify-end md:col-span-1">
                @if ($hasActiveFilters)
                    <flux:button variant="ghost" size="sm" wire:click="resetFilters">
                        {{ __('Clear') }}
                    </flux:button>
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <flux:text class="text-sm">
            {{ trans_choice(':count quotation|:count quotations', $quotations->total(), ['count' => $quotations->total()]) }}
        </flux:text>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        @if ($quotations->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon icon="document-text" class="size-6" />
                </div>

                @if ($hasActiveFilters)
                    <flux:heading size="md" class="mt-4">{{ __('No matching quotations') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('No quotations matched your current search or filter criteria.') }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="outline" wire:click="resetFilters">
                            {{ __('Clear filters') }}
                        </flux:button>
                    </div>
                @else
                    <flux:heading size="md" class="mt-4">{{ __('No quotations yet') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('Create your first quotation to start tracking customer quotes.') }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="primary" icon="plus" :href="route('quotations.create')" wire:navigate>
                            {{ __('Create Quotation') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Number') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Customer') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Date / Valid Until') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Grand Total') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                        @foreach ($quotations as $quotation)
                            @php($transitions = $quotation->status->allowedTransitions())
                            <tr wire:key="qt-row-{{ $quotation->id }}" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-zinc-800/80">
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <a
                                        href="{{ route('quotations.show', $quotation) }}"
                                        wire:navigate
                                        class="font-mono font-semibold text-[#1e3a5f] hover:underline dark:text-blue-300"
                                    >
                                        {{ $quotation->quotation_number }}
                                    </a>
                                    <div class="text-xs text-slate-500 dark:text-zinc-400">
                                        {{ $quotation->creator->name }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $quotation->customer_name }}</div>
                                    @if (filled($quotation->customer_company))
                                        <div class="text-xs text-slate-500 dark:text-zinc-400">{{ $quotation->customer_company }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                    <div>{{ $quotation->quotation_date->format('d M Y') }}</div>
                                    <div class="text-xs text-slate-500 dark:text-zinc-400">
                                        {{ __('Until :date', ['date' => $quotation->valid_until->format('d M Y')]) }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($transitions !== [])
                                        <flux:dropdown>
                                            <button type="button" class="inline-flex cursor-pointer items-center gap-1">
                                                <flux:badge :color="$quotation->status->badgeColor()" size="sm">
                                                    {{ $quotation->status->label() }}
                                                </flux:badge>
                                                <flux:icon icon="chevron-down" class="size-3.5 text-slate-400" />
                                            </button>

                                            <flux:menu>
                                                @foreach ($transitions as $nextStatus)
                                                    <flux:menu.item
                                                        wire:click="updateStatus({{ $quotation->id }}, '{{ $nextStatus->value }}')"
                                                    >
                                                        {{ __('Mark as :status', ['status' => $nextStatus->label()]) }}
                                                    </flux:menu.item>
                                                @endforeach
                                            </flux:menu>
                                        </flux:dropdown>
                                    @else
                                        <flux:badge :color="$quotation->status->badgeColor()" size="sm">
                                            {{ $quotation->status->label() }}
                                        </flux:badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-end font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $quotation->currency_code }} {{ number_format((float) $quotation->grand_total, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-end">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            :href="route('quotations.show', $quotation)"
                                            wire:navigate
                                            :aria-label="__('View :number', ['number' => $quotation->quotation_number])"
                                        />
                                        @if ($quotation->isEditable())
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="pencil-square"
                                                :href="route('quotations.edit', $quotation)"
                                                wire:navigate
                                                :aria-label="__('Edit :number', ['number' => $quotation->quotation_number])"
                                            />
                                        @endif
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="arrow-down-tray"
                                            :href="route('quotations.pdf.download', $quotation)"
                                            :aria-label="__('Download PDF :number', ['number' => $quotation->quotation_number])"
                                        />
                                        @can('delete', $quotation)
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="trash"
                                                class="text-red-600 hover:text-red-700 dark:text-red-400"
                                                wire:click="deleteQuotation({{ $quotation->id }})"
                                                wire:confirm="{{ __('Delete quotation :number? Its number will not be reused.', ['number' => $quotation->quotation_number]) }}"
                                                :aria-label="__('Delete :number', ['number' => $quotation->quotation_number])"
                                            />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($quotations->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5 dark:border-zinc-700">
                    {{ $quotations->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
