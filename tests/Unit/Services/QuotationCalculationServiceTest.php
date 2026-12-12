<?php

namespace Tests\Unit\Services;

use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Services\QuotationCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QuotationCalculationServiceTest extends TestCase
{
    private QuotationCalculationService $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new QuotationCalculationService;
    }

    public function test_half_up_rounding_uses_exact_decimal_math(): void
    {
        $this->assertSame('1.01', $this->calculator->roundHalfUp('1.005'));
        $this->assertSame('1.00', $this->calculator->roundHalfUp('1.004999'));
        $this->assertSame('2.35', $this->calculator->roundHalfUp('2.345'));
        $this->assertSame('0.01', $this->calculator->roundHalfUp('0.005'));
        $this->assertSame('0.00', $this->calculator->roundHalfUp('0.004'));
    }

    public function test_calculates_subtotal_and_grand_total_without_discount_or_tax(): void
    {
        $result = $this->calculator->calculate([
            ['quantity' => '1.50', 'unit_price' => '333.33'],
            ['quantity' => '2', 'unit_price' => '100.005'],
        ]);

        // 1.50 * 333.33 = 499.995 -> half-up 500.00
        // 2 * 100.005 = 200.01
        $this->assertSame('500.00', $result['items'][0]['line_gross']);
        $this->assertSame('200.01', $result['items'][1]['line_gross']);
        $this->assertSame('700.01', $result['subtotal']);
        $this->assertSame('0.00', $result['discount_total']);
        $this->assertSame('700.01', $result['taxable_amount']);
        $this->assertSame('0.00', $result['tax_amount']);
        $this->assertSame('700.01', $result['grand_total']);
    }

    public function test_calculates_line_and_overall_discounts_and_tax(): void
    {
        $lineResult = $this->calculator->calculate(
            items: [
                ['quantity' => '2', 'unit_price' => '500.00', 'discount_type' => DiscountType::Percent, 'discount_value' => '10'],
                ['quantity' => '1', 'unit_price' => '250.00', 'discount_type' => DiscountType::Fixed, 'discount_value' => '50'],
            ],
            discountMode: DiscountMode::Line,
            taxEnabled: true,
            taxRate: '18.00',
        );

        // Gross: 1000 + 250 = 1250; Discounts: 100 + 50 = 150; Taxable: 1100; Tax 18%: 198; Grand: 1298
        $this->assertSame('1250.00', $lineResult['subtotal']);
        $this->assertSame('150.00', $lineResult['discount_total']);
        $this->assertSame('1100.00', $lineResult['taxable_amount']);
        $this->assertSame('198.00', $lineResult['tax_amount']);
        $this->assertSame('1298.00', $lineResult['grand_total']);

        $overallResult = $this->calculator->calculate(
            items: [
                ['quantity' => '3', 'unit_price' => '100.00'],
            ],
            discountMode: DiscountMode::Overall,
            overallDiscountType: DiscountType::Percent,
            overallDiscountValue: '12.50',
            taxEnabled: true,
            taxRate: '15.00',
        );

        // Gross: 300; Overall 12.5% = 37.50; Taxable: 262.50; Tax 15% = 39.375 -> 39.38; Grand: 301.88
        $this->assertSame('300.00', $overallResult['subtotal']);
        $this->assertSame('37.50', $overallResult['discount_total']);
        $this->assertSame('262.50', $overallResult['taxable_amount']);
        $this->assertSame('39.38', $overallResult['tax_amount']);
        $this->assertSame('301.88', $overallResult['grand_total']);
    }

    public function test_rejects_zero_quantity_negative_price_and_excessive_discount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate([
            ['quantity' => '0', 'unit_price' => '100'],
        ]);
    }

    public function test_rejects_fixed_discount_exceeding_line_gross(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate(
            items: [
                ['quantity' => '1', 'unit_price' => '100.00', 'discount_type' => DiscountType::Fixed, 'discount_value' => '100.01'],
            ],
            discountMode: DiscountMode::Line,
        );
    }

    public function test_rejects_overall_fixed_discount_exceeding_subtotal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate(
            items: [
                ['quantity' => '2', 'unit_price' => '100.00'],
            ],
            discountMode: DiscountMode::Overall,
            overallDiscountType: DiscountType::Fixed,
            overallDiscountValue: '200.01',
        );
    }

    public function test_rejects_percentage_discount_over_100_or_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate(
            items: [
                ['quantity' => '1', 'unit_price' => '100.00'],
            ],
            discountMode: DiscountMode::Overall,
            overallDiscountType: DiscountType::Percent,
            overallDiscountValue: '100.01',
        );
    }

    public function test_full_100_percent_discount_results_in_zero_tax_and_grand_total(): void
    {
        $result = $this->calculator->calculate(
            items: [
                ['quantity' => '2', 'unit_price' => '500.00'],
            ],
            discountMode: DiscountMode::Overall,
            overallDiscountType: DiscountType::Percent,
            overallDiscountValue: '100.00',
            taxEnabled: true,
            taxRate: '18.00',
        );

        $this->assertSame('1000.00', $result['subtotal']);
        $this->assertSame('1000.00', $result['discount_total']);
        $this->assertSame('0.00', $result['taxable_amount']);
        $this->assertSame('0.00', $result['tax_amount']);
        $this->assertSame('0.00', $result['grand_total']);
    }

    public function test_none_discount_mode_ignores_any_passed_discount_fields(): void
    {
        $result = $this->calculator->calculate(
            items: [
                ['quantity' => '1', 'unit_price' => '1000.00', 'discount_type' => DiscountType::Percent, 'discount_value' => '50'],
            ],
            discountMode: DiscountMode::None,
            overallDiscountType: DiscountType::Fixed,
            overallDiscountValue: '200.00',
        );

        $this->assertSame('0.00', $result['discount_total']);
        $this->assertSame('1000.00', $result['grand_total']);
        $this->assertNull($result['items'][0]['discount_type']);
        $this->assertSame('0.00', $result['items'][0]['line_discount']);
    }
}
