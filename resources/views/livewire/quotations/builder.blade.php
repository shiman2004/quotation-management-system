<div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <flux:heading size="xl" level="1">
                    {{ $isEditing ? __('Edit Quotation') : __('Create Quotation') }}
                </flux:heading>
                <flux:badge color="zinc" size="sm" class="font-mono">
                    {{ $isEditing ? $documentNumberLabel : __('Next: :number', ['number' => $documentNumberLabel]) }}
                </flux:badge>
            </div>
            <flux:text class="mt-1">
                {{ __('Select a customer, add catalogue products or custom items, configure discounts and tax, and save.') }}
            </flux:text>
        </div>

        <div class="flex items-center gap-2">
            @if ($isEditing && $quotation)
                <flux:button variant="outline" icon="arrow-left" :href="route('quotations.show', $quotation)" wire:navigate>
                    {{ __('Back to Quotation') }}
                </flux:button>
            @else
                <flux:button variant="outline" icon="arrow-left" :href="route('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:button>
            @endif
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- Customer & Dates --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-800/60">
                <div class="flex items-center justify-between gap-2">
                    <flux:heading size="lg">{{ __('Customer') }}</flux:heading>
                    <flux:button type="button" size="sm" variant="outline" icon="plus" wire:click="openNewCustomerModal">
                        {{ __('New Customer') }}
                    </flux:button>
                </div>

                <div class="mt-4">
                    @if ($selectedCustomer)
                        <div class="flex items-start justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-zinc-700 dark:bg-zinc-900/60">
                            <div class="space-y-1 text-sm">
                                <div class="font-semibold text-slate-900 dark:text-white">
                                    {{ $selectedCustomer->name }}
                                </div>
                                @if (filled($selectedCustomer->company_name))
                                    <div class="text-slate-600 dark:text-zinc-300">{{ $selectedCustomer->company_name }}</div>
                                @endif
                                <div class="text-slate-600 dark:text-zinc-400">
                                    {{ $selectedCustomer->phone }}
                                    @if (filled($selectedCustomer->email))
                                        · {{ $selectedCustomer->email }}
                                    @endif
                                </div>
                                @if (filled($selectedCustomer->address))
                                    <div class="whitespace-pre-line text-xs text-slate-500 dark:text-zinc-400">
                                        {{ $selectedCustomer->address }}
                                    </div>
                                @endif
                            </div>

                            <flux:button type="button" size="sm" variant="ghost" wire:click="clearCustomer">
                                {{ __('Change') }}
                            </flux:button>
                        </div>
                    @else
                        <div class="space-y-3">
                            <flux:input
                                wire:model.live.debounce.250ms="customerSearch"
                                icon="magnifying-glass"
                                type="search"
                                :placeholder="__('Search customers by name, company, or phone...')"
                                clearable
                            />

                            @if ($customerResults->isEmpty())
                                <flux:text class="py-3 text-center text-sm">
                                    {{ __('No customers found. Create one with "New Customer".') }}
                                </flux:text>
                            @else
                                <div class="divide-y divide-slate-200 overflow-hidden rounded-lg border border-slate-200 dark:divide-zinc-700 dark:border-zinc-700">
                                    @foreach ($customerResults as $customerOption)
                                        <button
                                            type="button"
                                            wire:key="cust-opt-{{ $customerOption->id }}"
                                            wire:click="selectCustomer({{ $customerOption->id }})"
                                            class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-start text-sm transition-colors hover:bg-slate-50 dark:hover:bg-zinc-800"
                                        >
                                            <div>
                                                <div class="font-medium text-slate-900 dark:text-white">
                                                    {{ $customerOption->name }}
                                                </div>
                                                @if (filled($customerOption->company_name))
                                                    <div class="text-xs text-slate-500 dark:text-zinc-400">
                                                        {{ $customerOption->company_name }}
                                                    </div>
                                                @endif
                                            </div>
                                            <span class="shrink-0 text-xs text-slate-500 dark:text-zinc-400">
                                                {{ $customerOption->phone }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <flux:error name="customer_id" class="mt-2" />
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <flux:heading size="lg">{{ __('Quotation Dates') }}</flux:heading>

                <div class="mt-4 space-y-4">
                    <flux:input
                        wire:model.live="quotation_date"
                        :label="__('Quotation date')"
                        type="date"
                        required
                    />

                    <flux:input
                        wire:model="valid_until"
                        :label="__('Valid until')"
                        type="date"
                        required
                    />

                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                        {{ __('Currency: :currency · Tax-exclusive prices', ['currency' => $currencyCode]) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Items Section --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <flux:heading size="lg">{{ __('Line Items') }}</flux:heading>
                    <flux:text class="mt-0.5 text-sm">
                        {{ __('Pick active products from the catalogue (snapshotted on selection) or add custom items.') }}
                    </flux:text>
                </div>

                <flux:button type="button" variant="outline" icon="plus" wire:click="addCustomItem" data-test="add-custom-item-button">
                    {{ __('Add Custom Item') }}
                </flux:button>
            </div>

            {{-- Catalogue Product Picker --}}
            <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-900/50">
                <flux:input
                    wire:model.live.debounce.250ms="productSearch"
                    icon="magnifying-glass"
                    type="search"
                    :placeholder="__('Search active catalogue products by name or SKU to add...')"
                    clearable
                />

                @if ($productResults->isNotEmpty())
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($productResults as $productOption)
                            <button
                                type="button"
                                wire:key="prod-opt-{{ $productOption->id }}"
                                wire:click="addCatalogueProduct({{ $productOption->id }})"
                                class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-start text-sm transition-colors hover:border-[#1e3a5f] hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-blue-400"
                            >
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-slate-900 dark:text-white">
                                        {{ $productOption->name }}
                                    </div>
                                    <div class="truncate text-xs text-slate-500 dark:text-zinc-400">
                                        {{ $productOption->sku ?: __('No SKU') }} · {{ $productOption->unit }}
                                    </div>
                                </div>
                                <span class="shrink-0 font-medium tabular-nums text-[#1e3a5f] dark:text-blue-300">
                                    {{ $currencyCode }} {{ number_format((float) $productOption->selling_price, 2) }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <flux:text class="mt-3 text-xs">
                        {{ __('No active catalogue products match your search. You can still add a custom item.') }}
                    </flux:text>
                @endif
            </div>

            <flux:error name="items" class="mt-3" />

            {{-- Added Line Items --}}
            @if ($items === [])
                <div class="mt-5 rounded-lg border border-dashed border-slate-300 px-6 py-10 text-center dark:border-zinc-700">
                    <flux:text>
                        {{ __('No items added yet. Click a catalogue product above or use "Add Custom Item".') }}
                    </flux:text>
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($items as $index => $item)
                        <div
                            wire:key="quotation-item-{{ $index }}"
                            class="rounded-lg border border-slate-200 p-4 dark:border-zinc-700"
                        >
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">
                                        {{ __('Item #:num', ['num' => $index + 1]) }}
                                    </span>
                                    @if ($item['product_id'] !== null)
                                        <flux:badge color="blue" size="sm">{{ __('Catalogue') }}</flux:badge>
                                    @else
                                        <flux:badge color="zinc" size="sm">{{ __('Custom') }}</flux:badge>
                                    @endif
                                </div>

                                <flux:button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    class="text-red-600 hover:text-red-700 dark:text-red-400"
                                    wire:click="removeItem({{ $index }})"
                                    :aria-label="__('Remove item #:num', ['num' => $index + 1])"
                                />
                            </div>

                            <div class="grid gap-3 md:grid-cols-12">
                                <div class="md:col-span-4">
                                    <flux:input
                                        wire:model="items.{{ $index }}.product_name"
                                        :label="__('Item name')"
                                        type="text"
                                        required
                                        placeholder="{{ __('Product or service name') }}"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <flux:input
                                        wire:model="items.{{ $index }}.unit"
                                        :label="__('Unit')"
                                        type="text"
                                        maxlength="30"
                                        required
                                        placeholder="Piece"
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <flux:input
                                        wire:model.live.debounce.200ms="items.{{ $index }}.quantity"
                                        :label="__('Qty')"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        required
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <flux:input
                                        wire:model.live.debounce.200ms="items.{{ $index }}.unit_price"
                                        :label="__('Unit price')"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        required
                                    />
                                </div>

                                <div class="flex flex-col justify-end md:col-span-2">
                                    <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">{{ __('Line total') }}</span>
                                    <div class="mt-1.5 flex h-10 items-center justify-end rounded-lg bg-slate-50 px-3 font-semibold tabular-nums text-slate-900 dark:bg-zinc-900 dark:text-white">
                                        {{ number_format((float) ($preview['line_totals'][$index] ?? '0.00'), 2) }}
                                    </div>
                                </div>

                                @if ($discountMode === 'line')
                                    <div class="md:col-span-3">
                                        <flux:select
                                            wire:model.live="items.{{ $index }}.discount_type"
                                            :label="__('Line discount')"
                                        >
                                            <flux:select.option value="">{{ __('No discount') }}</flux:select.option>
                                            @foreach ($discountTypes as $typeOption)
                                                <flux:select.option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</flux:select.option>
                                            @endforeach
                                        </flux:select>
                                    </div>

                                    <div class="md:col-span-3">
                                        <flux:input
                                            wire:model.live.debounce.200ms="items.{{ $index }}.discount_value"
                                            :label="$item['discount_type'] === 'percent' ? __('Discount (%)') : __('Discount amount')"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="$item['discount_type'] === ''"
                                        />
                                    </div>

                                    <div class="flex items-end md:col-span-6">
                                        @if (bccomp($preview['line_discounts'][$index] ?? '0.00', '0', 2) > 0)
                                            <span class="pb-2.5 text-xs font-medium text-red-600 dark:text-red-400">
                                                {{ __('Line discount: -:currency :amount', [
                                                    'currency' => $currencyCode,
                                                    'amount' => number_format((float) ($preview['line_discounts'][$index] ?? '0.00'), 2),
                                                ]) }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <div class="md:col-span-4">
                                    <flux:input
                                        wire:model="items.{{ $index }}.product_code"
                                        :label="__('SKU / Code (optional)')"
                                        type="text"
                                        maxlength="50"
                                        placeholder="{{ __('Optional') }}"
                                    />
                                </div>

                                <div class="md:col-span-8">
                                    <flux:input
                                        wire:model="items.{{ $index }}.description"
                                        :label="__('Description (optional)')"
                                        type="text"
                                        placeholder="{{ __('Specifications or line notes') }}"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Discount & Tax Configuration --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <flux:heading size="lg">{{ __('Discount') }}</flux:heading>
                <flux:text class="mt-0.5 text-sm">
                    {{ __('Choose one discount mode: none, per-item, or overall quotation discount.') }}
                </flux:text>

                <div class="mt-4 space-y-4">
                    <flux:select wire:model.live="discountMode" :label="__('Discount mode')">
                        @foreach ($discountModes as $modeOption)
                            <flux:select.option value="{{ $modeOption->value }}">{{ $modeOption->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    @if ($discountMode === 'overall')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:select wire:model.live="overallDiscountType" :label="__('Discount type')">
                                @foreach ($discountTypes as $typeOption)
                                    <flux:select.option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>

                            <flux:input
                                wire:model.live.debounce.200ms="overallDiscountValue"
                                :label="$overallDiscountType === 'percent' ? __('Discount (%)') : __('Discount amount (:currency)', ['currency' => $currencyCode])"
                                type="number"
                                step="0.01"
                                min="0"
                                :max="$overallDiscountType === 'percent' ? 100 : null"
                                required
                            />
                        </div>
                    @elseif ($discountMode === 'line')
                        <flux:text class="text-xs">
                            {{ __('Configure percentage or fixed discounts on each line item above.') }}
                        </flux:text>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <flux:heading size="lg">{{ __('Tax') }}</flux:heading>
                <flux:text class="mt-0.5 text-sm">
                    @if ($allowTaxOverride)
                        {{ __('Defaults come from Company Settings and can be overridden for this quotation.') }}
                    @else
                        {{ __('Tax settings are locked to Company Settings defaults.') }}
                    @endif
                </flux:text>

                <div class="mt-4 space-y-4">
                    @if ($allowTaxOverride)
                        <flux:switch
                            wire:model.live="taxEnabled"
                            :label="__('Apply tax to this quotation')"
                        />

                        @if ($taxEnabled)
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input
                                    wire:model.live.debounce.200ms="taxName"
                                    :label="__('Tax name')"
                                    type="text"
                                    maxlength="30"
                                    required
                                    placeholder="VAT"
                                />

                                <flux:input
                                    wire:model.live.debounce.200ms="taxRate"
                                    :label="__('Tax rate (%)')"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    required
                                />
                            </div>
                        @endif
                    @else
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 dark:border-zinc-700 dark:bg-zinc-900/60 dark:text-zinc-300">
                            @if ($taxEnabled)
                                {{ __(':name at :rate% (tax-exclusive)', ['name' => $taxName, 'rate' => number_format((float) $taxRate, 2)]) }}
                            @else
                                {{ __('Tax disabled') }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Notes, Terms & Summary --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-800/60">
                <flux:textarea
                    wire:model="notes"
                    :label="__('Notes')"
                    rows="3"
                    placeholder="{{ __('Optional customer-facing notes') }}"
                />

                <flux:textarea
                    wire:model="terms"
                    :label="__('Terms & Conditions')"
                    rows="4"
                    placeholder="{{ __('Payment terms, delivery lead time, validity notes...') }}"
                />
            </div>

            <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <div class="space-y-3">
                    <flux:heading size="lg">{{ __('Summary') }}</flux:heading>

                    <dl class="space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600 dark:text-zinc-400">{{ __('Subtotal') }}</dt>
                            <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                {{ $currencyCode }} {{ number_format((float) $preview['subtotal'], 2) }}
                            </dd>
                        </div>

                        @if (bccomp($preview['discount_total'], '0', 2) > 0)
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-600 dark:text-zinc-400">
                                    @if ($discountMode === 'overall' && $overallDiscountType === 'percent')
                                        {{ __('Discount (:rate%)', ['rate' => number_format((float) $overallDiscountValue, 2)]) }}
                                    @else
                                        {{ __('Discount') }}
                                    @endif
                                </dt>
                                <dd class="font-medium tabular-nums text-red-600 dark:text-red-400">
                                    -{{ $currencyCode }} {{ number_format((float) $preview['discount_total'], 2) }}
                                </dd>
                            </div>
                        @endif

                        @if ($taxEnabled)
                            @if (bccomp($preview['discount_total'], '0', 2) > 0)
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-600 dark:text-zinc-400">{{ __('Taxable Amount') }}</dt>
                                    <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                        {{ $currencyCode }} {{ number_format((float) $preview['taxable_amount'], 2) }}
                                    </dd>
                                </div>
                            @endif

                            <div class="flex items-center justify-between">
                                <dt class="text-slate-600 dark:text-zinc-400">
                                    {{ $taxName ?: __('Tax') }} ({{ number_format((float) $taxRate, 2) }}%)
                                </dt>
                                <dd class="font-medium tabular-nums text-slate-900 dark:text-white">
                                    {{ $currencyCode }} {{ number_format((float) $preview['tax_amount'], 2) }}
                                </dd>
                            </div>
                        @endif

                        <flux:separator />

                        <div class="flex items-center justify-between pt-1 text-base">
                            <dt class="font-semibold text-slate-900 dark:text-white">{{ __('Grand Total') }}</dt>
                            <dd class="font-bold tabular-nums text-[#1e3a5f] dark:text-blue-300">
                                {{ $currencyCode }} {{ number_format((float) $preview['grand_total'], 2) }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-6 flex flex-col gap-2">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="save-quotation-button">
                        {{ $isEditing ? __('Update Quotation') : __('Save Quotation') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </form>

    {{-- Inline New Customer Modal --}}
    <flux:modal wire:model.self="showNewCustomerModal" class="w-full max-w-lg">
        <form wire:submit="createInlineCustomer" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('New Customer') }}</flux:heading>
                <flux:text class="mt-1 text-sm">
                    {{ __('Add a customer without leaving the quotation builder.') }}
                </flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="newCustomerName" :label="__('Customer name')" type="text" required />
                <flux:input wire:model="newCustomerCompany" :label="__('Company name')" type="text" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="newCustomerPhone" :label="__('Phone')" type="text" maxlength="30" required />
                <flux:input wire:model="newCustomerEmail" :label="__('Email')" type="email" />
            </div>

            <flux:textarea wire:model="newCustomerAddress" :label="__('Address')" rows="2" />

            <div class="flex items-center justify-end gap-2 pt-2">
                <flux:button type="button" variant="outline" wire:click="$set('showNewCustomerModal', false)">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" data-test="save-inline-customer-button">
                    {{ __('Add & Select') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
