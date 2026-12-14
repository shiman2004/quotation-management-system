<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Company settings') }}</flux:heading>

    <x-pages::settings.layout
        :heading="__('Company settings')"
        :subheading="__('Manage your company profile, quotation defaults, numbering prefix, and tax configuration')"
        :wide="true"
    >
        <form wire:submit="save" class="my-6 w-full space-y-8">
            {{-- Company Profile --}}
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Company profile') }}</flux:heading>
                    <flux:text class="mt-1 text-sm">
                        {{ __('Displayed on quotation headers and generated PDF documents.') }}
                    </flux:text>
                </div>

                <flux:input
                    wire:model="company_name"
                    :label="__('Company name')"
                    type="text"
                    required
                    autocomplete="organization"
                />

                {{-- Logo Upload --}}
                <div class="space-y-3">
                    <flux:label>{{ __('Company logo') }}</flux:label>

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="flex h-20 w-36 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-2 dark:border-zinc-700 dark:bg-zinc-900">
                            @if ($logo && ! $errors->has('logo'))
                                <img
                                    src="{{ $logo->temporaryUrl() }}"
                                    alt="{{ __('New company logo preview') }}"
                                    class="max-h-full max-w-full object-contain"
                                />
                            @elseif ($this->existingLogoUrl)
                                <img
                                    src="{{ $this->existingLogoUrl }}"
                                    alt="{{ $company_name }}"
                                    class="max-h-full max-w-full object-contain"
                                />
                            @else
                                <div class="flex flex-col items-center gap-1 text-slate-400 dark:text-zinc-500">
                                    <flux:icon icon="photo" class="size-6" />
                                    <span class="text-xs">{{ __('No logo') }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 space-y-2">
                            <input
                                type="file"
                                wire:model="logo"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-sm text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-[#1e3a5f] file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-[#162d4a] dark:text-zinc-300 dark:file:bg-blue-600 dark:file:hover:bg-blue-500"
                            />
                            <flux:text class="text-xs">
                                {{ __('PNG, JPG, or WebP up to 2 MB. SVG files are not supported.') }}
                            </flux:text>
                            <flux:error name="logo" />

                            @if ($this->existingLogoUrl)
                                <div>
                                    <flux:button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        icon="trash"
                                        wire:click="removeLogo"
                                        wire:confirm="{{ __('Remove the current company logo?') }}"
                                    >
                                        {{ __('Remove logo') }}
                                    </flux:button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="phone"
                        :label="__('Phone')"
                        type="text"
                        placeholder="+94 11 234 5678"
                    />

                    <flux:input
                        wire:model="email"
                        :label="__('Email')"
                        type="email"
                        placeholder="sales@company.com"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="website"
                        :label="__('Website')"
                        type="url"
                        placeholder="https://company.com"
                    />

                    <flux:input
                        wire:model="tax_registration_no"
                        :label="__('Tax registration no.')"
                        type="text"
                        placeholder="e.g. VAT / TIN number"
                    />
                </div>

                <flux:textarea
                    wire:model="address"
                    :label="__('Address')"
                    rows="3"
                    placeholder="{{ __('Street address, city, postal code') }}"
                />
            </div>

            <flux:separator />

            {{-- Quotation Defaults --}}
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Quotation defaults') }}</flux:heading>
                    <flux:text class="mt-1 text-sm">
                        {{ __('Default currency, document numbering prefix, validity period, and terms.') }}
                    </flux:text>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input
                        wire:model="currency_code"
                        :label="__('Currency code')"
                        type="text"
                        maxlength="3"
                        required
                        placeholder="LKR"
                        :description="__('3-letter ISO code (e.g. LKR, USD)')"
                    />

                    <flux:input
                        wire:model.live.debounce.300ms="quotation_prefix"
                        :label="__('Quotation prefix (optional)')"
                        type="text"
                        maxlength="10"
                        placeholder="{{ __('Optional (e.g. QT-)') }}"
                        :description="__('Next number: :preview (resets each year)', ['preview' => $this->nextNumberPreview])"
                    />

                    <flux:input
                        wire:model="default_validity_days"
                        :label="__('Default validity (days)')"
                        type="number"
                        min="1"
                        max="365"
                        required
                    />
                </div>

                <flux:textarea
                    wire:model="default_terms"
                    :label="__('Default terms & conditions')"
                    rows="4"
                    placeholder="{{ __('Payment terms, delivery schedule, or quotation validity notes...') }}"
                />
            </div>

            <flux:separator />

            {{-- Tax Configuration --}}
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Tax configuration') }}</flux:heading>
                    <flux:text class="mt-1 text-sm">
                        {{ __('Prices are tax-exclusive. Saved quotations snapshot the tax settings active at the time of saving.') }}
                    </flux:text>
                </div>

                <flux:switch
                    wire:model.live="tax_enabled"
                    :label="__('Enable tax on new quotations')"
                    :description="__('When enabled, new quotations apply the default tax rate below unless overridden.')"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="tax_name"
                        :label="__('Tax name')"
                        type="text"
                        maxlength="30"
                        required
                        placeholder="VAT"
                    />

                    <flux:input
                        wire:model="default_tax_rate"
                        :label="__('Default tax rate (%)')"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        required
                        placeholder="0.00"
                    />
                </div>

                <flux:switch
                    wire:model="allow_tax_override"
                    :label="__('Allow per-quotation tax rate override')"
                    :description="__('Lets users adjust or disable the tax rate on individual quotations.')"
                />
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <flux:button variant="primary" type="submit" data-test="save-company-settings-button">
                    {{ __('Save company settings') }}
                </flux:button>
            </div>
        </form>
    </x-pages::settings.layout>
</section>
