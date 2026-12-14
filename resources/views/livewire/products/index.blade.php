<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Product Catalogue') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Manage products, services, pricing, and categories for quotations.') }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="outline" icon="tag" wire:click="openCategoriesModal">
                {{ __('Categories') }}
            </flux:button>

            <flux:button variant="primary" icon="plus" :href="route('products.create')" wire:navigate>
                {{ __('Add Product') }}
            </flux:button>
        </div>
    </div>

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="grid flex-1 gap-3 sm:grid-cols-3 lg:max-w-3xl">
            <flux:input
                wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                type="search"
                :placeholder="__('Search name, SKU, or description...')"
                clearable
            />

            <flux:select wire:model.live="categoryFilter" :aria-label="__('Filter by category')">
                <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
                @foreach ($categories as $category)
                    <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="statusFilter" :aria-label="__('Filter by status')">
                <flux:select.option value="all">{{ __('All statuses') }}</flux:select.option>
                <flux:select.option value="active">{{ __('Active only') }}</flux:select.option>
                <flux:select.option value="inactive">{{ __('Inactive (Archived)') }}</flux:select.option>
            </flux:select>
        </div>

        <flux:text class="text-sm">
            {{ trans_choice(':count product|:count products', $products->total(), ['count' => $products->total()]) }}
        </flux:text>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        @if ($products->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-zinc-700 dark:text-zinc-300">
                    <flux:icon icon="cube" class="size-6" />
                </div>

                @if ($hasActiveFilters)
                    <flux:heading size="md" class="mt-4">{{ __('No matching products') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('No products matched your current search or filter criteria.') }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="outline" wire:click="resetFilters">
                            {{ __('Clear filters') }}
                        </flux:button>
                    </div>
                @else
                    <flux:heading size="md" class="mt-4">{{ __('No products yet') }}</flux:heading>
                    <flux:text class="mt-1 max-w-md">
                        {{ __('Add products or services to your catalogue so they can be quickly added to quotations.') }}
                    </flux:text>
                    <div class="mt-5">
                        <flux:button variant="primary" icon="plus" :href="route('products.create')" wire:navigate>
                            {{ __('Add Product') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-start text-sm dark:divide-zinc-700">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-zinc-900/60 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Product') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Category') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Unit') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Selling Price') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-start">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3.5 text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-zinc-700">
                        @foreach ($products as $product)
                            <tr wire:key="product-{{ $product->id }}" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-zinc-800/80">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-900 dark:text-white">
                                        {{ $product->name }}
                                    </div>
                                    @if (filled($product->sku))
                                        <div class="text-xs font-mono text-slate-500 dark:text-zinc-400">
                                            {{ $product->sku }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-zinc-300">
                                    {{ $product->unit }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-end font-medium tabular-nums text-slate-900 dark:text-white">
                                    {{ $currencyCode }} {{ number_format((float) $product->selling_price, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($product->is_active)
                                        <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                                    @else
                                        <flux:badge color="zinc" size="sm">{{ __('Inactive') }}</flux:badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-end">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="viewProduct({{ $product->id }})"
                                            :aria-label="__('View :name', ['name' => $product->name])"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil-square"
                                            :href="route('products.edit', $product)"
                                            wire:navigate
                                            :aria-label="__('Edit :name', ['name' => $product->name])"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            :icon="$product->is_active ? 'archive-box' : 'arrow-path'"
                                            wire:click="toggleActive({{ $product->id }})"
                                            :aria-label="$product->is_active ? __('Archive :name', ['name' => $product->name]) : __('Activate :name', ['name' => $product->name])"
                                        />
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                            wire:click="deleteProduct({{ $product->id }})"
                                            wire:confirm="{{ __('Delete :name? Existing quotation items keep their snapshot.', ['name' => $product->name]) }}"
                                            :aria-label="__('Delete :name', ['name' => $product->name])"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-3.5 dark:border-zinc-700">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- View Product Details Modal --}}
    <flux:modal wire:model.self="showViewModal" class="w-full max-w-lg">
        @if ($viewingProduct)
            <div class="space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="lg">{{ $viewingProduct->name }}</flux:heading>
                        @if (filled($viewingProduct->sku))
                            <flux:text class="mt-0.5 font-mono text-xs">{{ __('SKU: :sku', ['sku' => $viewingProduct->sku]) }}</flux:text>
                        @endif
                    </div>

                    @if ($viewingProduct->is_active)
                        <flux:badge color="green" size="sm">{{ __('Active') }}</flux:badge>
                    @else
                        <flux:badge color="zinc" size="sm">{{ __('Inactive') }}</flux:badge>
                    @endif
                </div>

                <flux:separator />

                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Category') }}</dt>
                        <dd class="mt-1 text-slate-900 dark:text-white">{{ $viewingProduct->category?->name ?? '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Unit') }}</dt>
                        <dd class="mt-1 text-slate-900 dark:text-white">{{ $viewingProduct->unit }}</dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Selling Price') }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ $currencyCode }} {{ number_format((float) $viewingProduct->selling_price, 2) }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-zinc-400">{{ __('Description') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-slate-700 dark:text-zinc-300">{{ $viewingProduct->description ?: '—' }}</dd>
                    </div>
                </dl>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="outline" wire:click="closeViewModal">
                        {{ __('Close') }}
                    </flux:button>
                    <flux:button variant="primary" icon="pencil-square" :href="route('products.edit', $viewingProduct)" wire:navigate>
                        {{ __('Edit') }}
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Manage Categories Modal --}}
    <flux:modal wire:model.self="showCategoriesModal" class="w-full max-w-md">
        @if ($showCategoriesModal)
            <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Product Categories') }}</flux:heading>
                <flux:text class="mt-1 text-sm">
                    {{ __('Group products for easier searching and filtering.') }}
                </flux:text>
            </div>

            <form wire:submit="createCategory" class="flex items-start gap-2">
                <div class="flex-1">
                    <flux:input
                        wire:model="newCategoryName"
                        type="text"
                        maxlength="100"
                        :placeholder="__('New category name')"
                    />
                </div>
                <flux:button variant="primary" type="submit" icon="plus">
                    {{ __('Add') }}
                </flux:button>
            </form>

            <flux:separator />

            @if ($categories->isEmpty())
                <flux:text class="py-4 text-center text-sm">
                    {{ __('No categories created yet.') }}
                </flux:text>
            @else
                <ul class="max-h-64 divide-y divide-slate-200 overflow-y-auto dark:divide-zinc-700">
                    @foreach ($categories as $category)
                        <li wire:key="category-{{ $category->id }}" class="flex items-center justify-between py-2.5 text-sm">
                            <div>
                                <span class="font-medium text-slate-900 dark:text-white">{{ $category->name }}</span>
                                <span class="ms-2 text-xs text-slate-500 dark:text-zinc-400">
                                    ({{ $category->products_count }})
                                </span>
                            </div>

                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="trash"
                                class="text-red-600 hover:text-red-700 dark:text-red-400"
                                wire:click="deleteCategory({{ $category->id }})"
                                wire:confirm="{{ __('Delete category :name? Products in this category will remain uncategorised.', ['name' => $category->name]) }}"
                                :aria-label="__('Delete category :name', ['name' => $category->name])"
                            />
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="flex justify-end pt-1">
                <flux:button variant="outline" wire:click="$set('showCategoriesModal', false)">
                    {{ __('Done') }}
                </flux:button>
            </div>
        </div>
        @endif
    </flux:modal>
</div>
