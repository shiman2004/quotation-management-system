<?php

namespace Tests\Feature\Quotations;

use App\Actions\Quotations\SaveQuotation;
use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Livewire\Quotations\Builder;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class DiscountsAndTaxTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_quotation_with_line_discounts_and_tax(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $settings = CompanySetting::current();
        $settings->tax_enabled = true;
        $settings->tax_name = 'VAT';
        $settings->default_tax_rate = '18.00';
        $settings->save();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->set('discountMode', 'line')
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Item A')
            ->set('items.0.unit', 'Piece')
            ->set('items.0.quantity', '2')
            ->set('items.0.unit_price', '500.00')
            ->set('items.0.discount_type', 'percent')
            ->set('items.0.discount_value', '10')
            ->call('addCustomItem')
            ->set('items.1.product_name', 'Item B')
            ->set('items.1.unit', 'Piece')
            ->set('items.1.quantity', '1')
            ->set('items.1.unit_price', '250.00')
            ->set('items.1.discount_type', 'fixed')
            ->set('items.1.discount_value', '50')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::with('items')->firstOrFail();

        $this->assertSame(DiscountMode::Line, $quotation->discount_mode);
        $this->assertNull($quotation->overall_discount_type);
        $this->assertSame('0.00', $quotation->overall_discount_value);
        $this->assertSame('1250.00', $quotation->subtotal);
        $this->assertSame('150.00', $quotation->discount_total);
        $this->assertSame('1100.00', $quotation->taxable_amount);
        $this->assertSame('198.00', $quotation->tax_amount);
        $this->assertSame('1298.00', $quotation->grand_total);

        $this->assertSame(DiscountType::Percent, $quotation->items[0]->discount_type);
        $this->assertSame('100.00', $quotation->items[0]->line_discount);
        $this->assertSame('900.00', $quotation->items[0]->line_total);

        $this->assertSame(DiscountType::Fixed, $quotation->items[1]->discount_type);
        $this->assertSame('50.00', $quotation->items[1]->line_discount);
        $this->assertSame('200.00', $quotation->items[1]->line_total);

        $this->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertSee('Item Discounts')
            ->assertSee('Taxable Amount')
            ->assertSee('1,100.00')
            ->assertSee('1,298.00');
    }

    public function test_user_can_create_quotation_with_overall_discount_and_reload_on_edit(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Consulting')
            ->set('items.0.unit', 'Day')
            ->set('items.0.quantity', '4')
            ->set('items.0.unit_price', '1000.00')
            ->set('discountMode', 'overall')
            ->set('overallDiscountType', 'fixed')
            ->set('overallDiscountValue', '500.00')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::firstOrFail();

        $this->assertSame(DiscountMode::Overall, $quotation->discount_mode);
        $this->assertSame(DiscountType::Fixed, $quotation->overall_discount_type);
        $this->assertSame('500.00', $quotation->overall_discount_value);
        $this->assertSame('4000.00', $quotation->subtotal);
        $this->assertSame('500.00', $quotation->discount_total);
        $this->assertSame('3500.00', $quotation->grand_total);

        Livewire::test(Builder::class, ['quotation' => $quotation])
            ->assertSet('discountMode', 'overall')
            ->assertSet('overallDiscountType', 'fixed')
            ->assertSet('overallDiscountValue', '500.00');
    }

    public function test_switching_discount_mode_clears_inactive_discount_fields(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('addCustomItem')
            ->set('discountMode', 'line')
            ->set('items.0.discount_type', 'percent')
            ->set('items.0.discount_value', '15')
            ->set('discountMode', 'overall')
            ->assertSet('items.0.discount_type', '')
            ->assertSet('items.0.discount_value', '0.00')
            ->set('overallDiscountValue', '200')
            ->set('discountMode', 'none')
            ->assertSet('overallDiscountValue', '0.00');
    }

    public function test_save_quotation_rejects_mixing_line_and_overall_discounts(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $this->expectException(ValidationException::class);

        app(SaveQuotation::class)->execute($staff, [
            'customer_id' => $customer->id,
            'quotation_date' => '2026-12-12',
            'valid_until' => '2026-12-31',
            'discount_mode' => DiscountMode::Line,
            'overall_discount_type' => DiscountType::Percent,
            'overall_discount_value' => '10.00',
            'items' => [
                [
                    'product_name' => 'Widget',
                    'unit' => 'Piece',
                    'quantity' => '1',
                    'unit_price' => '1000.00',
                    'discount_type' => DiscountType::Fixed,
                    'discount_value' => '50.00',
                ],
            ],
        ]);
    }

    public function test_per_quotation_tax_override_is_allowed_when_enabled_in_settings(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $settings = CompanySetting::current();
        $settings->tax_enabled = true;
        $settings->tax_name = 'VAT';
        $settings->default_tax_rate = '18.00';
        $settings->allow_tax_override = true;
        $settings->save();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Service')
            ->set('items.0.unit', 'Hour')
            ->set('items.0.quantity', '2')
            ->set('items.0.unit_price', '500.00')
            ->set('taxName', 'SSCL')
            ->set('taxRate', '2.50')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::firstOrFail();

        $this->assertTrue($quotation->tax_enabled);
        $this->assertSame('SSCL', $quotation->tax_name);
        $this->assertSame('2.50', $quotation->tax_rate);
        $this->assertSame('25.00', $quotation->tax_amount);
        $this->assertSame('1025.00', $quotation->grand_total);

        // Later settings changes must NOT alter the saved quotation
        $settings->default_tax_rate = '25.00';
        $settings->tax_name = 'GST';
        $settings->save();

        $quotation->refresh();
        $this->assertSame('SSCL', $quotation->tax_name);
        $this->assertSame('2.50', $quotation->tax_rate);
        $this->assertSame('1025.00', $quotation->grand_total);
    }

    public function test_tax_override_is_blocked_server_side_when_disabled_in_settings(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $settings = CompanySetting::current();
        $settings->tax_enabled = true;
        $settings->tax_name = 'VAT';
        $settings->default_tax_rate = '18.00';
        $settings->allow_tax_override = false;
        $settings->save();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Service')
            ->set('items.0.unit', 'Hour')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '1000.00')
            ->set('taxEnabled', false)
            ->set('taxRate', '0.00')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::firstOrFail();

        $this->assertTrue($quotation->tax_enabled);
        $this->assertSame('VAT', $quotation->tax_name);
        $this->assertSame('18.00', $quotation->tax_rate);
        $this->assertSame('180.00', $quotation->tax_amount);
        $this->assertSame('1180.00', $quotation->grand_total);
    }
}
