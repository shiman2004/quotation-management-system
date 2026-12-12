<div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">
                {{ $isEditing ? __('Edit Product') : __('Add Product') }}
            </flux:heading>
            <flux:text class="mt-1">
                {{ $isEditing ? __('Update product details. Existing quotation items will keep their original snapshot.') : __('Add a product or service to your catalogue.') }}
            </flux:text>
        </div>

        <flux:button variant="outline" icon="arrow-left" :href="route('products.index')" wire:navigate>
            {{ __('Back') }}
        </flux:button>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="name"
                    :label="__('Product / Service name')"
                    type="text"
                    required
                    autofocus
                    placeholder="{{ __('e.g. Web Development, Laser Printer') }}"
                />

                <flux:input
                    wire:model="sku"
                    :label="__('SKU / Code')"
                    type="text"
                    maxlength="50"
                    placeholder="{{ __('Optional (unique if provided)') }}"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model="category_id" :label="__('Category')">
                    <flux:select.option value="">{{ __('Uncategorised') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <div>
                    <flux:input
                        wire:model="unit"
                        :label="__('Unit')"
                        type="text"
                        maxlength="30"
                        list="product-unit-options"
                        required
                        placeholder="Piece"
                    />
                    <datalist id="product-unit-options">
                        <option value="Piece"></option>
                        <option value="Hour"></option>
                        <option value="Day"></option>
                        <option value="Service"></option>
                        <option value="Box"></option>
                        <option value="Set"></option>
                        <option value="Kg"></option>
                        <option value="Meter"></option>
                    </datalist>
                </div>

                <flux:input
                    wire:model="selling_price"
                    :label="__('Selling price (:currency)', ['currency' => $currencyCode])"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    placeholder="0.00"
                />
            </div>

            <flux:textarea
                wire:model="description"
                :label="__('Description')"
                rows="3"
                placeholder="{{ __('Optional product specifications or service scope') }}"
            />

            <flux:switch
                wire:model="is_active"
                :label="__('Active in catalogue')"
                :description="__('Only active products can be selected when creating new quotations.')"
            />

            <div class="flex items-center justify-end gap-3 pt-2">
                <flux:button variant="outline" :href="route('products.index')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit" data-test="save-product-button">
                    {{ $isEditing ? __('Update Product') : __('Create Product') }}
                </flux:button>
            </div>
        </form>
    </div>
</div>
