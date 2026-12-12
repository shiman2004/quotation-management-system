<?php

namespace App\Services;

use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use InvalidArgumentException;

/**
 * Pure, stateless financial calculation engine for quotations.
 *
 * Uses PHP bcmath string arithmetic exclusively and applies half-up rounding
 * to 2 decimal places at every step (line gross, line discount, overall
 * discount, tax). The same service produces live previews and saved totals.
 */
class QuotationCalculationService
{
    /**
     * Calculate line totals and document summary totals.
     *
     * @param  list<array{
     *     quantity: string,
     *     unit_price: string,
     *     discount_type?: DiscountType|string|null,
     *     discount_value?: string|null
     * }>  $items
     * @return array{
     *     items: list<array{
     *         quantity: string,
     *         unit_price: string,
     *         discount_type: DiscountType|null,
     *         discount_value: string,
     *         line_gross: string,
     *         line_discount: string,
     *         line_total: string
     *     }>,
     *     subtotal: string,
     *     discount_total: string,
     *     taxable_amount: string,
     *     tax_amount: string,
     *     grand_total: string
     * }
     */
    public function calculate(
        array $items,
        DiscountMode $discountMode = DiscountMode::None,
        ?DiscountType $overallDiscountType = null,
        string $overallDiscountValue = '0.00',
        bool $taxEnabled = false,
        string $taxRate = '0.00',
    ): array {
        $calculatedItems = [];
        $subtotal = '0.00';
        $lineDiscountSum = '0.00';

        foreach ($items as $index => $item) {
            $quantity = $this->normalizeDecimal($item['quantity'], "items.{$index}.quantity");
            $unitPrice = $this->normalizeDecimal($item['unit_price'], "items.{$index}.unit_price");

            if (bccomp($quantity, '0', 6) <= 0) {
                throw new InvalidArgumentException("Quantity for item #{$index} must be greater than zero.");
            }

            if (bccomp($unitPrice, '0', 6) < 0) {
                throw new InvalidArgumentException("Unit price for item #{$index} cannot be negative.");
            }

            $lineGross = $this->roundHalfUp(bcmul($quantity, $unitPrice, 6));

            $lineDiscountType = null;
            $lineDiscountValue = '0.00';
            $lineDiscount = '0.00';

            if ($discountMode === DiscountMode::Line) {
                $rawType = $item['discount_type'] ?? null;
                $lineDiscountType = $rawType instanceof DiscountType
                    ? $rawType
                    : (is_string($rawType) && $rawType !== '' ? DiscountType::from($rawType) : null);

                if ($lineDiscountType !== null) {
                    $lineDiscountValue = $this->normalizeDecimal(
                        $item['discount_value'] ?? '0',
                        "items.{$index}.discount_value",
                    );

                    $lineDiscount = $this->computeDiscount($lineGross, $lineDiscountType, $lineDiscountValue, "item #{$index}");
                    $lineDiscountValue = $this->roundHalfUp($lineDiscountValue);
                }
            }

            $lineTotal = bcsub($lineGross, $lineDiscount, 2);

            if (bccomp($lineTotal, '0', 2) < 0) {
                throw new InvalidArgumentException("Line total for item #{$index} cannot be negative.");
            }

            $subtotal = bcadd($subtotal, $lineGross, 2);
            $lineDiscountSum = bcadd($lineDiscountSum, $lineDiscount, 2);

            $calculatedItems[] = [
                'quantity' => $this->roundHalfUp($quantity),
                'unit_price' => $this->roundHalfUp($unitPrice),
                'discount_type' => $lineDiscountType,
                'discount_value' => $lineDiscountValue,
                'line_gross' => $lineGross,
                'line_discount' => $lineDiscount,
                'line_total' => $lineTotal,
            ];
        }

        $discountTotal = match ($discountMode) {
            DiscountMode::None => '0.00',
            DiscountMode::Line => $lineDiscountSum,
            DiscountMode::Overall => $overallDiscountType !== null
                ? $this->computeDiscount(
                    $subtotal,
                    $overallDiscountType,
                    $this->normalizeDecimal($overallDiscountValue, 'overall_discount_value'),
                    'overall discount',
                )
                : '0.00',
        };

        $taxableAmount = bcsub($subtotal, $discountTotal, 2);

        if (bccomp($taxableAmount, '0', 2) < 0) {
            throw new InvalidArgumentException('Taxable amount cannot be negative.');
        }

        $taxAmount = '0.00';

        if ($taxEnabled) {
            $normalizedRate = $this->normalizeDecimal($taxRate, 'tax_rate');

            if (bccomp($normalizedRate, '0', 6) < 0 || bccomp($normalizedRate, '100', 6) > 0) {
                throw new InvalidArgumentException('Tax rate must be between 0 and 100.');
            }

            $taxAmount = $this->roundHalfUp(
                bcdiv(bcmul($taxableAmount, $normalizedRate, 6), '100', 6),
            );
        }

        $grandTotal = bcadd($taxableAmount, $taxAmount, 2);

        return [
            'items' => $calculatedItems,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'taxable_amount' => $taxableAmount,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Half-up round a numeric string to 2 decimal places without float conversion.
     *
     * @param  numeric-string  $value
     * @return numeric-string
     */
    public function roundHalfUp(string $value): string
    {
        $adjusted = bccomp($value, '0', 6) < 0
            ? bcsub($value, '0.005', 6)
            : bcadd($value, '0.005', 6);

        return bcadd($adjusted, '0', 2);
    }

    /**
     * @param  numeric-string  $baseAmount
     * @param  numeric-string  $discountValue
     * @return numeric-string
     */
    private function computeDiscount(
        string $baseAmount,
        DiscountType $type,
        string $discountValue,
        string $context,
    ): string {
        if (bccomp($discountValue, '0', 6) < 0) {
            throw new InvalidArgumentException("Discount value for {$context} cannot be negative.");
        }

        if ($type === DiscountType::Percent) {
            if (bccomp($discountValue, '100', 6) > 0) {
                throw new InvalidArgumentException("Percentage discount for {$context} cannot exceed 100%.");
            }

            return $this->roundHalfUp(
                bcdiv(bcmul($baseAmount, $discountValue, 6), '100', 6),
            );
        }

        $fixed = $this->roundHalfUp($discountValue);

        if (bccomp($fixed, $baseAmount, 2) > 0) {
            throw new InvalidArgumentException("Fixed discount for {$context} cannot exceed {$baseAmount}.");
        }

        return $fixed;
    }

    /**
     * @return numeric-string
     */
    private function normalizeDecimal(string $value, string $field): string
    {
        $trimmed = trim($value);

        if ($trimmed === '' || ! is_numeric($trimmed)) {
            throw new InvalidArgumentException("Field [{$field}] must be a valid number.");
        }

        return $trimmed;
    }
}
