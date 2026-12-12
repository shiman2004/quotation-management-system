<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Welcome back, :name.', ['name' => auth()->user()->name]) }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('quotations.create')" wire:navigate>
            {{ __('Create Quotation') }}
        </flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <div class="flex items-center justify-between gap-3">
                    <flux:text class="text-sm font-medium">{{ $stat['label'] }}</flux:text>
                    <div class="flex size-9 items-center justify-center rounded-lg bg-[#1e3a5f]/10 text-[#1e3a5f] dark:bg-blue-500/15 dark:text-blue-300">
                        <flux:icon :icon="$stat['icon']" class="size-5" />
                    </div>
                </div>

                <div class="mt-3 text-2xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-white">
                    {{ number_format($stat['value']) }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex flex-1 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Recent Quotations') }}</flux:heading>
            <flux:button size="sm" variant="ghost" :href="route('quotations.index')" wire:navigate>
                {{ __('View all') }}
            </flux:button>
        </div>

        @if ($recentQuotations->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center px-6 py-14 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon icon="document-text" class="size-6" />
                </div>

                <flux:heading size="md" class="mt-4">{{ __('No quotations yet') }}</flux:heading>
                <flux:text class="mt-1 max-w-md">
                    {{ __('Create your first quotation to see recent activity here.') }}
                </flux:text>
                <div class="mt-5">
                    <flux:button variant="primary" icon="plus" :href="route('quotations.create')" wire:navigate>
                        {{ __('Create Quotation') }}
                    </flux:button>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Number') }}</th>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Customer') }}</th>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Date') }}</th>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Status') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Total') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('View') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                        @foreach ($recentQuotations as $quotation)
                            <tr wire:key="recent-qt-{{ $quotation->id }}" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-zinc-800/80">
                                <td class="whitespace-nowrap px-6 py-3.5 font-mono font-medium text-slate-900 dark:text-white">
                                    {{ $quotation->quotation_number }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $quotation->customer_name }}</div>
                                    @if (filled($quotation->customer_company))
                                        <div class="text-xs text-slate-500 dark:text-zinc-400">{{ $quotation->customer_company }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-slate-600 dark:text-zinc-400">
                                    {{ $quotation->quotation_date->format('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5">
                                    <flux:badge :color="$quotation->status->badgeColor()" size="sm">
                                        {{ $quotation->status->label() }}
                                    </flux:badge>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-end font-medium tabular-nums text-slate-900 dark:text-white">
                                    {{ $quotation->currency_code }} {{ number_format((float) $quotation->grand_total, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-end">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="eye"
                                        :href="route('quotations.show', $quotation)"
                                        wire:navigate
                                        :aria-label="__('View :number', ['number' => $quotation->quotation_number])"
                                    />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
