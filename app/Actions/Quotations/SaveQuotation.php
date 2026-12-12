<?php

namespace App\Actions\Quotations;

use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Enums\QuotationStatus;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\QuotationCalculationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SaveQuotation
{
    public function __construct(
        private readonly QuotationCalculationService $calculator,
        private readonly DocumentNumberService $documentNumbers,
    ) {}

    /**
     * Create or update a quotation and its line items in a single transaction.
     *
     * @param  array{
     *     customer_id: int,
     *     quotation_date: string,
     *     valid_until: string,
     *     discount_mode?: DiscountMode,
     *     overall_discount_type?: DiscountType|null,
     *     overall_discount_value?: string,
     *     tax_enabled?: bool,
     *     tax_name?: string|null,
     *     tax_rate?: string,
     *     notes?: string|null,
     *     terms?: string|null,
     *     items: list<array{
     *         product_id?: int|null,
     *         product_name: string,
     *         product_code?: string|null,
     *         description?: string|null,
     *         unit: string,
     *         quantity: string,
     *         unit_price: string,
     *         discount_type?: DiscountType|null,
     *         discount_value?: string|null
     *     }>
     * }  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function execute(User $actor, array $data, ?Quotation $quotation = null): Quotation
    {
        if ($quotation instanceof Quotation && ! $quotation->isEditable()) {
            throw new AuthorizationException('This quotation is locked and can no longer be edited.');
        }

        if ($data['items'] === []) {
            throw ValidationException::withMessages([
                'items' => __('Add at least one item to the quotation.'),
            ]);
        }

        $customer = Customer::query()->find($data['customer_id']);

        if (! $customer instanceof Customer) {
            throw ValidationException::withMessages([
                'customer_id' => __('Please select a valid customer.'),
            ]);
        }

        $settings = CompanySetting::current();

        $discountMode = $data['discount_mode'] ?? DiscountMode::None;
        $overallDiscountType = $discountMode === DiscountMode::Overall
            ? ($data['overall_discount_type'] ?? null)
            : null;
        $overallDiscountValue = $discountMode === DiscountMode::Overall && $overallDiscountType !== null
            ? ($data['overall_discount_value'] ?? '0.00')
            : '0.00';

        $this->guardMutuallyExclusiveDiscounts($discountMode, $data);

        if ($settings->allow_tax_override) {
            $taxEnabled = $data['tax_enabled'] ?? $settings->tax_enabled;
            $taxName = $taxEnabled ? ($this->nullableTrimmed($data['tax_name'] ?? null) ?? $settings->tax_name) : null;
            $taxRate = $taxEnabled ? ($data['tax_rate'] ?? $settings->default_tax_rate) : '0.00';
        } elseif ($quotation instanceof Quotation) {
            $taxEnabled = $quotation->tax_enabled;
            $taxName = $quotation->tax_enabled ? $quotation->tax_name : null;
            $taxRate = $quotation->tax_enabled ? $quotation->tax_rate : '0.00';
        } else {
            $taxEnabled = $settings->tax_enabled;
            $taxName = $settings->tax_enabled ? $settings->tax_name : null;
            $taxRate = $settings->tax_enabled ? $settings->default_tax_rate : '0.00';
        }

        try {
            $calculated = $this->calculator->calculate(
                items: $data['items'],
                discountMode: $discountMode,
                overallDiscountType: $overallDiscountType,
                overallDiscountValue: $overallDiscountValue,
                taxEnabled: $taxEnabled,
                taxRate: $taxRate,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'items' => $e->getMessage(),
            ]);
        }

        $normalizedOverallDiscountValue = is_numeric($overallDiscountValue)
            ? $this->calculator->roundHalfUp($overallDiscountValue)
            : '0.00';

        $normalizedTaxRate = is_numeric($taxRate)
            ? $this->calculator->roundHalfUp($taxRate)
            : '0.00';

        return DB::transaction(function () use (
            $actor,
            $quotation,
            $customer,
            $settings,
            $data,
            $discountMode,
            $overallDiscountType,
            $normalizedOverallDiscountValue,
            $taxEnabled,
            $taxName,
            $normalizedTaxRate,
            $calculated,
        ): Quotation {
            $attributes = [
                'customer_id' => $customer->id,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'],
                'customer_name' => $customer->name,
                'customer_company' => $customer->company_name,
                'customer_phone' => $customer->phone,
                'customer_email' => $customer->email,
                'customer_address' => $customer->address,
                'currency_code' => $quotation instanceof Quotation ? $quotation->currency_code : $settings->currency_code,
                'discount_mode' => $discountMode,
                'overall_discount_type' => $overallDiscountType,
                'overall_discount_value' => $normalizedOverallDiscountValue,
                'subtotal' => $calculated['subtotal'],
                'discount_total' => $calculated['discount_total'],
                'taxable_amount' => $calculated['taxable_amount'],
                'tax_enabled' => $taxEnabled,
                'tax_name' => $taxName,
                'tax_rate' => $normalizedTaxRate,
                'tax_amount' => $calculated['tax_amount'],
                'grand_total' => $calculated['grand_total'],
                'notes' => $this->nullableTrimmed($data['notes'] ?? null),
                'terms' => $this->nullableTrimmed($data['terms'] ?? null),
            ];

            if ($quotation instanceof Quotation) {
                $quotation->update($attributes);
                $quotation->items()->delete();
            } else {
                $quotation = Quotation::query()->create([
                    ...$attributes,
                    'quotation_number' => $this->documentNumbers->nextNumber(),
                    'created_by' => $actor->id,
                    'status' => QuotationStatus::Draft,
                ]);
            }

            foreach ($data['items'] as $index => $itemInput) {
                $calcItem = $calculated['items'][$index];

                $quotation->items()->create([
                    'product_id' => $itemInput['product_id'] ?? null,
                    'sort_order' => $index,
                    'product_name' => trim($itemInput['product_name']),
                    'product_code' => $this->nullableTrimmed($itemInput['product_code'] ?? null),
                    'description' => $this->nullableTrimmed($itemInput['description'] ?? null),
                    'unit' => trim($itemInput['unit']),
                    'quantity' => $calcItem['quantity'],
                    'unit_price' => $calcItem['unit_price'],
                    'discount_type' => $calcItem['discount_type'],
                    'discount_value' => $calcItem['discount_value'],
                    'line_gross' => $calcItem['line_gross'],
                    'line_discount' => $calcItem['line_discount'],
                    'line_total' => $calcItem['line_total'],
                ]);
            }

            return $quotation->load('items');
        });
    }

    /**
     * Reject payloads that mix line and overall discounts.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function guardMutuallyExclusiveDiscounts(DiscountMode $mode, array $data): void
    {
        $overallValue = $data['overall_discount_value'] ?? null;
        $hasOverall = ($data['overall_discount_type'] ?? null) !== null
            && is_string($overallValue)
            && is_numeric($overallValue)
            && bccomp($overallValue, '0', 2) > 0;

        $hasLine = false;
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $item) {
                $itemValue = is_array($item) ? ($item['discount_value'] ?? null) : null;
                if (
                    is_array($item)
                    && ($item['discount_type'] ?? null) !== null
                    && is_string($itemValue)
                    && is_numeric($itemValue)
                    && bccomp($itemValue, '0', 2) > 0
                ) {
                    $hasLine = true;
                    break;
                }
            }
        }

        if ($mode === DiscountMode::Line && $hasOverall) {
            throw ValidationException::withMessages([
                'discount_mode' => __('Overall discount cannot be combined with individual item discounts.'),
            ]);
        }

        if ($mode === DiscountMode::Overall && $hasLine) {
            throw ValidationException::withMessages([
                'discount_mode' => __('Individual item discounts cannot be combined with an overall discount.'),
            ]);
        }
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
