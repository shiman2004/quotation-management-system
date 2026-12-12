<div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">
                {{ $isEditing ? __('Edit Customer') : __('Add Customer') }}
            </flux:heading>
            <flux:text class="mt-1">
                {{ $isEditing ? __('Update customer contact details.') : __('Create a new customer record for quotations.') }}
            </flux:text>
        </div>

        <flux:button variant="outline" icon="arrow-left" :href="route('customers.index')" wire:navigate>
            {{ __('Back') }}
        </flux:button>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="name"
                    :label="__('Customer name')"
                    type="text"
                    required
                    autofocus
                    placeholder="{{ __('Full name or primary contact') }}"
                />

                <flux:input
                    wire:model="company_name"
                    :label="__('Company name')"
                    type="text"
                    placeholder="{{ __('Optional') }}"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="phone"
                    :label="__('Phone')"
                    type="text"
                    maxlength="30"
                    required
                    placeholder="+94 77 123 4567"
                />

                <flux:input
                    wire:model="email"
                    :label="__('Email')"
                    type="email"
                    placeholder="contact@company.com"
                />
            </div>

            <flux:textarea
                wire:model="address"
                :label="__('Address')"
                rows="3"
                placeholder="{{ __('Billing or street address (optional)') }}"
            />

            <div class="flex items-center justify-end gap-3 pt-2">
                <flux:button variant="outline" :href="route('customers.index')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" data-test="save-customer-button">
                    {{ $isEditing ? __('Update Customer') : __('Create Customer') }}
                </flux:button>
            </div>
        </form>
    </div>
</div>
