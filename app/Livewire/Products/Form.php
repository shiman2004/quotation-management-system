<?php

namespace App\Livewire\Products;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?Product $product = null;

    public string $name = '';

    public string $sku = '';

    public string $category_id = '';

    public string $unit = 'Piece';

    public string $selling_price = '';

    public string $description = '';

    public bool $is_active = true;

    public function mount(?Product $product = null): void
    {
        if ($product instanceof Product && $product->exists) {
            $this->product = $product;
            $this->name = $product->name;
            $this->sku = $product->sku ?? '';
            $this->category_id = $product->category_id !== null ? (string) $product->category_id : '';
            $this->unit = $product->unit;
            $this->selling_price = $product->selling_price;
            $this->description = $product->description ?? '';
            $this->is_active = $product->is_active;
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $productId = $this->product instanceof Product && $this->product->exists
            ? $this->product->id
            : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:50',
                $productId !== null
                    ? Rule::unique('products', 'sku')->ignore($productId)
                    : Rule::unique('products', 'sku'),
            ],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:30'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->sku = trim($this->sku);
        $this->selling_price = trim($this->selling_price);

        $validated = $this->validate();

        $rawPrice = (string) $validated['selling_price'];
        $formattedPrice = is_numeric($rawPrice) ? bcadd($rawPrice, '0', 2) : '0.00';

        $attributes = [
            'name' => trim($validated['name']),
            'sku' => $this->nullableTrimmed($validated['sku'] ?? null),
            'category_id' => filled($validated['category_id'] ?? null) ? (int) $validated['category_id'] : null,
            'unit' => trim($validated['unit']),
            'selling_price' => $formattedPrice,
            'description' => $this->nullableTrimmed($validated['description'] ?? null),
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->product instanceof Product && $this->product->exists) {
            $this->product->update($attributes);
            Flux::toast(variant: 'success', text: __('Product updated.'));
        } else {
            Product::query()->create($attributes);
            Flux::toast(variant: 'success', text: __('Product created.'));
        }

        $this->redirect(route('products.index'), navigate: true);
    }

    public function render(): View
    {
        $isEditing = $this->product instanceof Product && $this->product->exists;

        return view('livewire.products.form', [
            'isEditing' => $isEditing,
            'categories' => Category::query()->orderBy('name')->get(),
            'currencyCode' => CompanySetting::current()->currency_code,
        ])->title($isEditing ? __('Edit Product') : __('Add Product'));
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
