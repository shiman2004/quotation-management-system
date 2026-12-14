<?php

namespace App\Livewire\Quotations;

use App\Actions\Quotations\SaveQuotation;
use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Services\QuotationCalculationService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Builder extends Component
{
    public ?Quotation $quotation = null;

    public ?int $customer_id = null;

    public string $customerSearch = '';

    public bool $showNewCustomerModal = false;

    public string $newCustomerName = '';

    public string $newCustomerCompany = '';

    public string $newCustomerPhone = '';

    public string $newCustomerEmail = '';

    public string $newCustomerAddress = '';

    public string $quotation_date = '';

    public string $valid_until = '';

    public int $defaultValidityDays = 30;

    public string $currencyCode = 'LKR';

    public string $discountMode = 'none';

    public string $overallDiscountType = 'percent';

    public string $overallDiscountValue = '0.00';

    #[Locked]
    public bool $allowTaxOverride = true;

    #[Locked]
    public string $nextNumberPreview = '';

    public bool $taxEnabled = false;

    public string $taxName = 'VAT';

    public string $taxRate = '0.00';

    public string $notes = '';

    public string $terms = '';

    public string $productSearch = '';

    /**
     * @var list<array{
     *     product_id: int|null,
     *     product_name: string,
     *     product_code: string,
     *     description: string,
     *     unit: string,
     *     quantity: string,
     *     unit_price: string,
     *     discount_type: string,
     *     discount_value: string
     * }>
     */
    public array $items = [];

    public function mount(?Quotation $quotation = null): void
    {
        $settings = CompanySetting::current();
        $this->defaultValidityDays = $settings->default_validity_days;
        $this->allowTaxOverride = $settings->allow_tax_override;

        if ($quotation instanceof Quotation && $quotation->exists) {
            $this->authorize('update', $quotation);

            $quotation->load('items');

            $this->quotation = $quotation;
            $this->customer_id = $quotation->customer_id;
            $this->quotation_date = $quotation->quotation_date->toDateString();
            $this->valid_until = $quotation->valid_until->toDateString();
            $this->currencyCode = $quotation->currency_code;
            $this->discountMode = $quotation->discount_mode->value;
            $this->overallDiscountType = $quotation->overall_discount_type !== null
                ? $quotation->overall_discount_type->value
                : DiscountType::Percent->value;
            $this->overallDiscountValue = $quotation->overall_discount_value;
            $this->taxEnabled = $quotation->tax_enabled;
            $this->taxName = $quotation->tax_name ?? $settings->tax_name;
            $this->taxRate = $quotation->tax_rate;
            $this->notes = $quotation->notes ?? '';
            $this->terms = $quotation->terms ?? '';

            $this->items = array_values($quotation->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'product_code' => $item->product_code ?? '',
                'description' => $item->description ?? '',
                'unit' => $item->unit,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'discount_type' => $item->discount_type !== null ? $item->discount_type->value : '',
                'discount_value' => $item->discount_value,
            ])->all());

            return;
        }

        $today = CarbonImmutable::today();
        $this->quotation_date = $today->toDateString();
        $this->valid_until = $today->addDays($this->defaultValidityDays)->toDateString();
        $this->currencyCode = $settings->currency_code;
        $this->nextNumberPreview = $settings->nextQuotationNumberPreview();
        $this->taxEnabled = $settings->tax_enabled;
        $this->taxName = $settings->tax_name;
        $this->taxRate = $settings->default_tax_rate;
        $this->terms = $settings->default_terms ?? '';
    }

    public function updatedQuotationDate(string $value): void
    {
        if (! $this->quotation instanceof Quotation && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $value);

            if ($parsed instanceof CarbonImmutable) {
                $this->valid_until = $parsed->addDays($this->defaultValidityDays)->toDateString();
            }
        }
    }

    public function updatedDiscountMode(string $value): void
    {
        if ($value === DiscountMode::None->value) {
            $this->overallDiscountValue = '0.00';
            $this->clearLineDiscounts();
        } elseif ($value === DiscountMode::Line->value) {
            $this->overallDiscountValue = '0.00';
        } elseif ($value === DiscountMode::Overall->value) {
            $this->clearLineDiscounts();
        }

        $this->resetErrorBag(['discountMode', 'overallDiscountType', 'overallDiscountValue']);
    }

    public function selectCustomer(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);
        $this->customer_id = $customer->id;
        $this->customerSearch = '';
        $this->resetErrorBag('customer_id');
    }

    public function clearCustomer(): void
    {
        $this->customer_id = null;
    }

    public function openNewCustomerModal(): void
    {
        $this->resetErrorBag([
            'newCustomerName',
            'newCustomerCompany',
            'newCustomerPhone',
            'newCustomerEmail',
            'newCustomerAddress',
        ]);
        $this->newCustomerName = '';
        $this->newCustomerCompany = '';
        $this->newCustomerPhone = '';
        $this->newCustomerEmail = '';
        $this->newCustomerAddress = '';
        $this->showNewCustomerModal = true;
    }

    public function createInlineCustomer(): void
    {
        $validated = $this->validate([
            'newCustomerName' => ['required', 'string', 'max:255'],
            'newCustomerCompany' => ['nullable', 'string', 'max:255'],
            'newCustomerPhone' => ['required', 'string', 'max:30'],
            'newCustomerEmail' => ['nullable', 'email', 'max:255'],
            'newCustomerAddress' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'newCustomerName' => __('customer name'),
            'newCustomerCompany' => __('company name'),
            'newCustomerPhone' => __('phone'),
            'newCustomerEmail' => __('email'),
            'newCustomerAddress' => __('address'),
        ]);

        $customer = Customer::query()->create([
            'name' => trim($validated['newCustomerName']),
            'company_name' => $this->nullableTrimmed($validated['newCustomerCompany'] ?? null),
            'phone' => trim($validated['newCustomerPhone']),
            'email' => $this->nullableTrimmed($validated['newCustomerEmail'] ?? null),
            'address' => $this->nullableTrimmed($validated['newCustomerAddress'] ?? null),
        ]);

        $this->customer_id = $customer->id;
        $this->customerSearch = '';
        $this->showNewCustomerModal = false;
        $this->resetErrorBag('customer_id');

        Flux::toast(variant: 'success', text: __('Customer added and selected.'));
    }

    public function addCatalogueProduct(int $productId): void
    {
        $product = Product::active()->findOrFail($productId);

        $this->items[] = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_code' => $product->sku ?? '',
            'description' => $product->description ?? '',
            'unit' => $product->unit,
            'quantity' => '1.00',
            'unit_price' => $product->selling_price,
            'discount_type' => '',
            'discount_value' => '0.00',
        ];

        $this->productSearch = '';
        $this->resetErrorBag('items');
    }

    public function addCustomItem(): void
    {
        $this->items[] = [
            'product_id' => null,
            'product_name' => '',
            'product_code' => '',
            'description' => '',
            'unit' => 'Piece',
            'quantity' => '1.00',
            'unit_price' => '0.00',
            'discount_type' => '',
            'discount_value' => '0.00',
        ];

        $this->resetErrorBag('items');
    }

    public function removeItem(int $index): void
    {
        if (array_key_exists($index, $this->items)) {
            $items = $this->items;
            unset($items[$index]);
            $this->items = array_values($items);
        }
    }

    public function save(SaveQuotation $saveQuotation): void
    {
        $rules = [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:quotation_date'],
            'discountMode' => ['required', Rule::enum(DiscountMode::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.product_code' => ['nullable', 'string', 'max:50'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
        ];

        if ($this->discountMode === DiscountMode::Overall->value) {
            $rules['overallDiscountType'] = ['required', Rule::enum(DiscountType::class)];
            $rules['overallDiscountValue'] = [
                'required',
                'numeric',
                'min:0',
                $this->overallDiscountType === DiscountType::Percent->value ? 'max:100' : 'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ];
        }

        if ($this->discountMode === DiscountMode::Line->value) {
            $rules['items.*.discount_type'] = ['nullable', Rule::enum(DiscountType::class)];
            $rules['items.*.discount_value'] = ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'];
        }

        if ($this->allowTaxOverride) {
            $rules['taxEnabled'] = ['boolean'];
            $rules['taxName'] = ['required_if:taxEnabled,true', 'nullable', 'string', 'max:30'];
            $rules['taxRate'] = ['required_if:taxEnabled,true', 'nullable', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'];
        }

        $this->validate($rules, [
            'customer_id.required' => __('Please select a customer.'),
            'items.required' => __('Add at least one item to the quotation.'),
            'items.min' => __('Add at least one item to the quotation.'),
        ], [
            'items.*.product_name' => __('item name'),
            'items.*.unit' => __('unit'),
            'items.*.quantity' => __('quantity'),
            'items.*.unit_price' => __('unit price'),
            'items.*.discount_type' => __('item discount type'),
            'items.*.discount_value' => __('item discount value'),
            'overallDiscountType' => __('overall discount type'),
            'overallDiscountValue' => __('overall discount value'),
            'taxName' => __('tax name'),
            'taxRate' => __('tax rate'),
        ]);

        $mode = DiscountMode::from($this->discountMode);

        $normalizedItems = [];
        foreach ($this->items as $item) {
            $itemDiscountType = $mode === DiscountMode::Line && $item['discount_type'] !== ''
                ? DiscountType::from($item['discount_type'])
                : null;

            $normalizedItems[] = [
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'product_code' => $item['product_code'],
                'description' => $item['description'],
                'unit' => $item['unit'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'discount_type' => $itemDiscountType,
                'discount_value' => $itemDiscountType !== null ? ($item['discount_value'] !== '' ? $item['discount_value'] : '0.00') : '0.00',
            ];
        }

        /** @var User $actor */
        $actor = Auth::user();

        $saved = $saveQuotation->execute(
            actor: $actor,
            data: [
                'customer_id' => (int) $this->customer_id,
                'quotation_date' => $this->quotation_date,
                'valid_until' => $this->valid_until,
                'discount_mode' => $mode,
                'overall_discount_type' => $mode === DiscountMode::Overall ? DiscountType::from($this->overallDiscountType) : null,
                'overall_discount_value' => $mode === DiscountMode::Overall ? $this->overallDiscountValue : '0.00',
                'tax_enabled' => $this->taxEnabled,
                'tax_name' => $this->taxName,
                'tax_rate' => $this->taxRate,
                'notes' => $this->notes,
                'terms' => $this->terms,
                'items' => $normalizedItems,
            ],
            quotation: $this->quotation,
        );

        Flux::toast(
            variant: 'success',
            text: $this->quotation instanceof Quotation
                ? __('Quotation :number updated.', ['number' => $saved->quotation_number])
                : __('Quotation :number created.', ['number' => $saved->quotation_number]),
        );

        $this->redirect(route('quotations.show', $saved), navigate: true);
    }

    public function render(QuotationCalculationService $calculator): View
    {
        $isEditing = $this->quotation instanceof Quotation && $this->quotation->exists;

        $selectedCustomer = $this->customer_id !== null
            ? Customer::query()->withTrashed()->find($this->customer_id)
            : null;

        $customerResults = $selectedCustomer === null
            ? Customer::query()
                ->select(['id', 'name', 'company_name', 'phone'])
                ->search($this->customerSearch)
                ->orderBy('name')
                ->limit(8)
                ->get()
            : collect();

        $productResults = trim($this->productSearch) !== ''
            ? Product::active()
                ->select(['id', 'name', 'sku', 'unit', 'selling_price'])
                ->search($this->productSearch)
                ->orderBy('name')
                ->limit(8)
                ->get()
            : Product::active()
                ->select(['id', 'name', 'sku', 'unit', 'selling_price'])
                ->orderBy('name')
                ->limit(6)
                ->get();

        $preview = $this->buildLivePreview($calculator);

        return view('livewire.quotations.builder', [
            'isEditing' => $isEditing,
            'documentNumberLabel' => $isEditing
                ? $this->quotation->quotation_number
                : $this->nextNumberPreview,
            'selectedCustomer' => $selectedCustomer,
            'customerResults' => $customerResults,
            'productResults' => $productResults,
            'preview' => $preview,
            'discountModes' => DiscountMode::cases(),
            'discountTypes' => DiscountType::cases(),
        ])->title($isEditing ? __('Edit Quotation :number', ['number' => $this->quotation->quotation_number]) : __('Create Quotation'));
    }

    private function clearLineDiscounts(): void
    {
        $updated = [];

        foreach ($this->items as $item) {
            $item['discount_type'] = '';
            $item['discount_value'] = '0.00';
            $updated[] = $item;
        }

        $this->items = $updated;
    }

    /**
     * Produce a safe live preview even while the user is mid-edit.
     *
     * @return array{
     *     line_totals: array<int, string>,
     *     line_discounts: array<int, string>,
     *     subtotal: string,
     *     discount_total: string,
     *     taxable_amount: string,
     *     tax_amount: string,
     *     grand_total: string
     * }
     */
    private function buildLivePreview(QuotationCalculationService $calculator): array
    {
        $lineTotals = [];
        $lineDiscounts = [];
        $validItems = [];
        $indexMap = [];
        $mode = DiscountMode::tryFrom($this->discountMode) ?? DiscountMode::None;

        foreach ($this->items as $index => $item) {
            $qty = trim($item['quantity']);
            $price = trim($item['unit_price']);

            if (is_numeric($qty) && bccomp($qty, '0', 6) > 0 && is_numeric($price) && bccomp($price, '0', 6) >= 0) {
                $indexMap[count($validItems)] = $index;
                $discountType = $mode === DiscountMode::Line ? DiscountType::tryFrom($item['discount_type']) : null;
                $discountValue = trim($item['discount_value']);

                $validItems[] = [
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount_type' => $discountType,
                    'discount_value' => ($discountType !== null && is_numeric($discountValue)) ? $discountValue : '0.00',
                ];
            } else {
                $lineTotals[$index] = '0.00';
                $lineDiscounts[$index] = '0.00';
            }
        }

        if ($validItems === []) {
            return [
                'line_totals' => $lineTotals,
                'line_discounts' => $lineDiscounts,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'taxable_amount' => '0.00',
                'tax_amount' => '0.00',
                'grand_total' => '0.00',
            ];
        }

        $overallType = $mode === DiscountMode::Overall ? DiscountType::tryFrom($this->overallDiscountType) : null;
        $overallVal = trim($this->overallDiscountValue);
        $taxRate = trim($this->taxRate);

        try {
            $result = $calculator->calculate(
                items: $validItems,
                discountMode: $mode,
                overallDiscountType: $overallType,
                overallDiscountValue: is_numeric($overallVal) ? $overallVal : '0.00',
                taxEnabled: $this->taxEnabled,
                taxRate: is_numeric($taxRate) ? $taxRate : '0.00',
            );

            foreach ($result['items'] as $calcIndex => $calcItem) {
                $lineTotals[$indexMap[$calcIndex]] = $calcItem['line_total'];
                $lineDiscounts[$indexMap[$calcIndex]] = $calcItem['line_discount'];
            }

            return [
                'line_totals' => $lineTotals,
                'line_discounts' => $lineDiscounts,
                'subtotal' => $result['subtotal'],
                'discount_total' => $result['discount_total'],
                'taxable_amount' => $result['taxable_amount'],
                'tax_amount' => $result['tax_amount'],
                'grand_total' => $result['grand_total'],
            ];
        } catch (InvalidArgumentException) {
            return [
                'line_totals' => $lineTotals,
                'line_discounts' => $lineDiscounts,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'taxable_amount' => '0.00',
                'tax_amount' => '0.00',
                'grand_total' => '0.00',
            ];
        }
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
