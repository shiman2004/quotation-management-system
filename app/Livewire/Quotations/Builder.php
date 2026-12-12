<?php

namespace App\Livewire\Quotations;

use App\Actions\Quotations\SaveQuotation;
use App\Enums\DiscountMode;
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
use InvalidArgumentException;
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
     *     unit_price: string
     * }>
     */
    public array $items = [];

    public function mount(?Quotation $quotation = null): void
    {
        $settings = CompanySetting::current();
        $this->defaultValidityDays = $settings->default_validity_days;

        if ($quotation instanceof Quotation && $quotation->exists) {
            if (! $quotation->isEditable()) {
                abort(403, 'This quotation is locked and can no longer be edited.');
            }

            $quotation->load('items');

            $this->quotation = $quotation;
            $this->customer_id = $quotation->customer_id;
            $this->quotation_date = $quotation->quotation_date->toDateString();
            $this->valid_until = $quotation->valid_until->toDateString();
            $this->currencyCode = $quotation->currency_code;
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
            ])->all());

            return;
        }

        $today = CarbonImmutable::today();
        $this->quotation_date = $today->toDateString();
        $this->valid_until = $today->addDays($this->defaultValidityDays)->toDateString();
        $this->currencyCode = $settings->currency_code;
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
        $this->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:quotation_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.product_code' => ['nullable', 'string', 'max:50'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
        ], [
            'customer_id.required' => __('Please select a customer.'),
            'items.required' => __('Add at least one item to the quotation.'),
            'items.min' => __('Add at least one item to the quotation.'),
        ], [
            'items.*.product_name' => __('item name'),
            'items.*.unit' => __('unit'),
            'items.*.quantity' => __('quantity'),
            'items.*.unit_price' => __('unit price'),
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        $saved = $saveQuotation->execute(
            actor: $actor,
            data: [
                'customer_id' => (int) $this->customer_id,
                'quotation_date' => $this->quotation_date,
                'valid_until' => $this->valid_until,
                'discount_mode' => DiscountMode::None,
                'tax_enabled' => $this->taxEnabled,
                'tax_name' => $this->taxName,
                'tax_rate' => $this->taxRate,
                'notes' => $this->notes,
                'terms' => $this->terms,
                'items' => $this->items,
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
        $settings = CompanySetting::current();

        $selectedCustomer = $this->customer_id !== null
            ? Customer::query()->withTrashed()->find($this->customer_id)
            : null;

        $customerResults = $selectedCustomer === null
            ? Customer::query()
                ->search($this->customerSearch)
                ->orderBy('name')
                ->limit(8)
                ->get()
            : collect();

        $productResults = trim($this->productSearch) !== ''
            ? Product::active()
                ->with('category')
                ->search($this->productSearch)
                ->orderBy('name')
                ->limit(8)
                ->get()
            : Product::active()
                ->with('category')
                ->orderBy('name')
                ->limit(6)
                ->get();

        $preview = $this->buildLivePreview($calculator);

        return view('livewire.quotations.builder', [
            'isEditing' => $isEditing,
            'documentNumberLabel' => $isEditing
                ? $this->quotation->quotation_number
                : $settings->nextQuotationNumberPreview(),
            'selectedCustomer' => $selectedCustomer,
            'customerResults' => $customerResults,
            'productResults' => $productResults,
            'preview' => $preview,
        ])->title($isEditing ? __('Edit Quotation :number', ['number' => $this->quotation->quotation_number]) : __('Create Quotation'));
    }

    /**
     * Produce a safe live preview even while the user is mid-edit.
     *
     * @return array{
     *     line_totals: array<int, string>,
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
        $validItems = [];
        $indexMap = [];

        foreach ($this->items as $index => $item) {
            $qty = trim($item['quantity']);
            $price = trim($item['unit_price']);

            if (is_numeric($qty) && bccomp($qty, '0', 6) > 0 && is_numeric($price) && bccomp($price, '0', 6) >= 0) {
                $indexMap[count($validItems)] = $index;
                $validItems[] = [
                    'quantity' => $qty,
                    'unit_price' => $price,
                ];
            } else {
                $lineTotals[$index] = '0.00';
            }
        }

        if ($validItems === []) {
            return [
                'line_totals' => $lineTotals,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'taxable_amount' => '0.00',
                'tax_amount' => '0.00',
                'grand_total' => '0.00',
            ];
        }

        try {
            $result = $calculator->calculate(
                items: $validItems,
                discountMode: DiscountMode::None,
                taxEnabled: $this->taxEnabled,
                taxRate: $this->taxRate,
            );

            foreach ($result['items'] as $calcIndex => $calcItem) {
                $lineTotals[$indexMap[$calcIndex]] = $calcItem['line_total'];
            }

            return [
                'line_totals' => $lineTotals,
                'subtotal' => $result['subtotal'],
                'discount_total' => $result['discount_total'],
                'taxable_amount' => $result['taxable_amount'],
                'tax_amount' => $result['tax_amount'],
                'grand_total' => $result['grand_total'],
            ];
        } catch (InvalidArgumentException) {
            return [
                'line_totals' => $lineTotals,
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
