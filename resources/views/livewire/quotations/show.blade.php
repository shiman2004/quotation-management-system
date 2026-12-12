<div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <flux:heading size="xl" level="1" class="font-mono">
                    {{ $quotation->quotation_number }}
                </flux:heading>
                <flux:badge :color="$quotation->status->badgeColor()" size="sm">
                    {{ $quotation->status->label() }}
                </flux:badge>
            </div>
            <flux:text class="mt-1 text-sm">
                {{ __('Created by :name on :date', ['name' => $quotation->creator->name, 'date' => $quotation->quotation_date->format('d M Y')]) }}
                · {{ __('Valid until :date', ['date' => $quotation->valid_until->format('d M Y')]) }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <flux:button variant="outline" icon="arrow-left" :href="route('quotations.index')" wire:navigate>
                {{ __('All Quotations') }}
            </flux:button>

            <flux:button
                variant="outline"
                icon="eye"
                :href="route('quotations.pdf.preview', $quotation)"
                target="_blank"
                rel="noopener"
            >
                {{ __('Preview PDF') }}
            </flux:button>

            <flux:button
                variant="outline"
                icon="arrow-down-tray"
                :href="route('quotations.pdf.download', $quotation)"
            >
                {{ __('Download PDF') }}
            </flux:button>

            <flux:button
                type="button"
                variant="outline"
                icon="printer"
                onclick="window.print()"
            >
                {{ __('Print') }}
            </flux:button>

            @if ($allowedTransitions !== [])
                <flux:dropdown>
                    <flux:button variant="outline" icon-trailing="chevron-down">
                        {{ __('Change Status') }}
                    </flux:button>

                    <flux:menu>
                        @foreach ($allowedTransitions as $nextStatus)
                            <flux:menu.item wire:click="updateStatus('{{ $nextStatus->value }}')">
                                {{ __('Mark as :status', ['status' => $nextStatus->label()]) }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            @endif

            @if ($quotation->isEditable())
                <flux:button variant="primary" icon="pencil-square" :href="route('quotations.edit', $quotation)" wire:navigate>
                    {{ __('Edit Quotation') }}
                </flux:button>
            @endif

            @can('delete', $quotation)
                <flux:button
                    type="button"
                    variant="danger"
                    icon="trash"
                    wire:click="deleteQuotation"
                    wire:confirm="{{ __('Delete quotation :number? Its number will not be reused.', ['number' => $quotation->quotation_number]) }}"
                >
                    {{ __('Delete') }}
                </flux:button>
            @endcan
        </div>
    </div>

    {{-- Customer & Meta --}}
    <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
            <flux:heading size="sm" class="uppercase tracking-wide text-slate-500 dark:text-zinc-400">
                {{ __('Prepared For') }}
            </flux:heading>
            <div class="mt-3 space-y-1 text-sm">
                <div class="text-base font-semibold text-slate-900 dark:text-white">
                    {{ $quotation->customer_name }}
                </div>
                @if (filled($quotation->customer_company))
                    <div class="text-slate-700 dark:text-zinc-300">{{ $quotation->customer_company }}</div>
                @endif
                <div class="text-slate-600 dark:text-zinc-400">{{ $quotation->customer_phone }}</div>
                @if (filled($quotation->customer_email))
                    <div class="text-slate-600 dark:text-zinc-400">{{ $quotation->customer_email }}</div>
                @endif
                @if (filled($quotation->customer_address))
                    <div class="whitespace-pre-line pt-1 text-slate-600 dark:text-zinc-400">
                        {{ $quotation->customer_address }}
                    </div>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
            <flux:heading size="sm" class="uppercase tracking-wide text-slate-500 dark:text-zinc-400">
                {{ __('Quotation Details') }}
            </flux:heading>
            <dl class="mt-3 grid grid-cols-2 gap-y-2 text-sm">
                <dt class="text-slate-500 dark:text-zinc-400">{{ __('Quotation No.') }}</dt>
                <dd class="font-mono font-medium text-slate-900 dark:text-white">{{ $quotation->quotation_number }}</dd>

                <dt class="text-slate-500 dark:text-zinc-400">{{ __('Date') }}</dt>
                <dd class="text-slate-900 dark:text-white">{{ $quotation->quotation_date->format('d M Y') }}</dd>

                <dt class="text-slate-500 dark:text-zinc-400">{{ __('Valid Until') }}</dt>
                <dd class="text-slate-900 dark:text-white">{{ $quotation->valid_until->format('d M Y') }}</dd>

                <dt class="text-slate-500 dark:text-zinc-400">{{ __('Currency') }}</dt>
                <dd class="text-slate-900 dark:text-white">{{ $quotation->currency_code }}</dd>
            </dl>
        </div>
    </div>

    {{-- Line Items Table --}}
    @php($showLineDiscountColumn = $quotation->discount_mode === \App\Enums\DiscountMode::Line)
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-start">#</th>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('Item') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-start">{{ __('Unit') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-end">{{ __('Qty') }}</th>
                        <th scope="col" class="px-5 py-3.5 text-end">{{ __('Unit Price') }}</th>
                        @if ($showLineDiscountColumn)
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Discount') }}</th>
                        @endif
                        <th scope="col" class="px-5 py-3.5 text-end">{{ __('Line Total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                    @foreach ($quotation->items as $index => $item)
                        <tr wire:key="show-item-{{ $item->id }}">
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500 dark:text-zinc-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $item->product_name }}</div>
                                @if (filled($item->product_code))
                                    <div class="font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $item->product_code }}</div>
                                @endif
                                @if (filled($item->description))
                                    <div class="mt-0.5 text-xs text-slate-600 dark:text-zinc-400">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                {{ $item->unit }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end tabular-nums text-slate-700 dark:text-zinc-300">
                                {{ number_format((float) $item->quantity, 2) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-end tabular-nums text-slate-700 dark:text-zinc-300">
                                {{ number_format((float) $item->unit_price, 2) }}
                            </td>
                            @if ($showLineDiscountColumn)
                                <td class="whitespace-nowrap px-5 py-3.5 text-end tabular-nums text-slate-700 dark:text-zinc-300">
                                    @if (bccomp($item->line_discount, '0', 2) > 0)
                                        <span class="text-red-600 dark:text-red-400">
                                            -{{ number_format((float) $item->line_discount, 2) }}
                                        </span>
                                        @if ($item->discount_type === \App\Enums\DiscountType::Percent)
                                            <span class="block text-xs text-slate-500 dark:text-zinc-400">
                                                ({{ number_format((float) $item->discount_value, 2) }}%)
                                            </span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            <td class="whitespace-nowrap px-5 py-3.5 text-end font-medium tabular-nums text-slate-900 dark:text-white">
                                {{ number_format((float) $item->line_total, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Notes, Terms & Totals --}}
    <div class="grid gap-6 md:grid-cols-2">
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
            @if (filled($quotation->notes))
                <div>
                    <flux:heading size="sm">{{ __('Notes') }}</flux:heading>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600 dark:text-zinc-300">{{ $quotation->notes }}</p>
                </div>
            @endif

            @if (filled($quotation->terms))
                <div>
                    <flux:heading size="sm">{{ __('Terms & Conditions') }}</flux:heading>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600 dark:text-zinc-300">{{ $quotation->terms }}</p>
                </div>
            @endif

            @if (blank($quotation->notes) && blank($quotation->terms))
                <flux:text class="text-sm">{{ __('No additional notes or terms recorded.') }}</flux:text>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
            <dl class="space-y-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-600 dark:text-zinc-400">{{ __('Subtotal') }}</dt>
                    <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                        {{ $quotation->currency_code }} {{ number_format((float) $quotation->subtotal, 2) }}
                    </dd>
                </div>

                @if (bccomp($quotation->discount_total, '0', 2) > 0)
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-600 dark:text-zinc-400">
                            @if ($quotation->discount_mode === \App\Enums\DiscountMode::Overall && $quotation->overall_discount_type === \App\Enums\DiscountType::Percent)
                                {{ __('Overall Discount (:rate%)', ['rate' => number_format((float) $quotation->overall_discount_value, 2)]) }}
                            @elseif ($quotation->discount_mode === \App\Enums\DiscountMode::Line)
                                {{ __('Item Discounts') }}
                            @else
                                {{ __('Overall Discount') }}
                            @endif
                        </dt>
                        <dd class="font-medium tabular-nums text-red-600 dark:text-red-400">
                            -{{ $quotation->currency_code }} {{ number_format((float) $quotation->discount_total, 2) }}
                        </dd>
                    </div>
                @endif

                @if ($quotation->tax_enabled)
                    @if (bccomp($quotation->discount_total, '0', 2) > 0)
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">{{ __('Taxable Amount') }}</dt>
                            <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                {{ $quotation->currency_code }} {{ number_format((float) $quotation->taxable_amount, 2) }}
                            </dd>
                        </div>
                    @endif

                    <div class="flex items-center justify-between">
                        <dt class="text-slate-600 dark:text-zinc-400">
                            {{ $quotation->tax_name ?? __('Tax') }} ({{ number_format((float) $quotation->tax_rate, 2) }}%)
                        </dt>
                        <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                            {{ $quotation->currency_code }} {{ number_format((float) $quotation->tax_amount, 2) }}
                        </dd>
                    </div>
                @endif

                <flux:separator />

                <div class="flex items-center justify-between pt-1 text-base">
                    <dt class="font-semibold text-slate-900 dark:text-white">{{ __('Grand Total') }}</dt>
                    <dd class="font-bold tabular-nums text-[#1e3a5f] dark:text-blue-300">
                        {{ $quotation->currency_code }} {{ number_format((float) $quotation->grand_total, 2) }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>
