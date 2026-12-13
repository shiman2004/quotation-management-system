<?php

namespace Tests\Feature\Quotations;

use App\Enums\QuotationStatus;
use App\Livewire\Quotations\Builder;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class QuotationBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_quotation_routes(): void
    {
        $quotation = Quotation::factory()->create();

        $this->get(route('quotations.create'))->assertRedirect(route('login'));
        $this->get(route('quotations.show', $quotation))->assertRedirect(route('login'));
        $this->get(route('quotations.edit', $quotation))->assertRedirect(route('login'));
    }

    public function test_user_can_create_quotation_with_catalogue_snapshot_and_custom_item(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create([
            'name' => 'Ruwan Silva',
            'company_name' => 'Apex Holdings',
            'phone' => '+94 77 222 3333',
            'email' => 'ruwan@apex.lk',
            'address' => '10 Main Street, Colombo',
        ]);

        $product = Product::factory()->create([
            'name' => 'Network Switch',
            'sku' => 'SW-24P',
            'description' => '24-port gigabit switch',
            'unit' => 'Piece',
            'selling_price' => '25000.00',
            'is_active' => true,
        ]);

        $settings = CompanySetting::current();
        $settings->tax_enabled = true;
        $settings->tax_name = 'VAT';
        $settings->default_tax_rate = '18.00';
        $settings->save();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->call('addCatalogueProduct', $product->id)
            ->set('items.0.quantity', '2')
            ->set('items.0.unit_price', '24000.00') // price override
            ->call('addCustomItem')
            ->set('items.1.product_name', 'On-site Installation')
            ->set('items.1.unit', 'Service')
            ->set('items.1.quantity', '1.50')
            ->set('items.1.unit_price', '5000.00')
            ->set('notes', 'Delivery within 5 working days.')
            ->call('save')
            ->assertHasNoErrors();

        $expectedNumber = now()->format('y').'001';
        $quotation = Quotation::with('items')->firstOrFail();

        $this->assertSame($expectedNumber, $quotation->quotation_number);
        $this->assertSame(QuotationStatus::Draft, $quotation->status);
        $this->assertSame($staff->id, $quotation->created_by);
        $this->assertSame('Ruwan Silva', $quotation->customer_name);
        $this->assertSame('Apex Holdings', $quotation->customer_company);
        $this->assertSame('55500.00', $quotation->subtotal); // 48000 + 7500
        $this->assertSame('9990.00', $quotation->tax_amount); // 18% of 55500
        $this->assertSame('65490.00', $quotation->grand_total);
        $this->assertCount(2, $quotation->items);

        $this->assertSame($product->id, $quotation->items[0]->product_id);
        $this->assertSame('Network Switch', $quotation->items[0]->product_name);
        $this->assertSame('SW-24P', $quotation->items[0]->product_code);
        $this->assertSame('24000.00', $quotation->items[0]->unit_price);
        $this->assertSame('48000.00', $quotation->items[0]->line_total);

        $this->assertNull($quotation->items[1]->product_id);
        $this->assertTrue($quotation->items[1]->isCustom());
        $this->assertSame('On-site Installation', $quotation->items[1]->product_name);
        $this->assertSame('7500.00', $quotation->items[1]->line_total);

        // Editing catalogue product and customer afterwards must NOT alter saved snapshots
        $product->update(['name' => 'Renamed Switch', 'selling_price' => '99999.00']);
        $customer->update(['name' => 'Changed Customer Name']);

        $quotation->refresh()->load('items');
        $this->assertSame('Ruwan Silva', $quotation->customer_name);
        $this->assertSame('Network Switch', $quotation->items[0]->product_name);
        $this->assertSame('24000.00', $quotation->items[0]->unit_price);

        $this->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertSee($expectedNumber)
            ->assertSee('Ruwan Silva')
            ->assertSee('Network Switch')
            ->assertSee('On-site Installation')
            ->assertSee('65,490.00');
    }

    public function test_inactive_catalogue_products_are_not_selectable_in_builder(): void
    {
        $staff = User::factory()->create();
        $active = Product::factory()->create(['name' => 'Active Item', 'is_active' => true]);
        $inactive = Product::factory()->inactive()->create(['name' => 'Archived Item']);

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->assertSee($active->name)
            ->assertDontSee($inactive->name);

        Livewire::test(Builder::class)
            ->call('addCatalogueProduct', $inactive->id)
            ->assertNotFound();
    }

    public function test_user_can_create_customer_inline_inside_builder(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('openNewCustomerModal')
            ->set('newCustomerName', 'Inline Client')
            ->set('newCustomerCompany', 'Quick Corp')
            ->set('newCustomerPhone', '+94 77 888 9999')
            ->call('createInlineCustomer')
            ->assertHasNoErrors()
            ->assertSet('showNewCustomerModal', false)
            ->assertSee('Inline Client')
            ->assertSee('Quick Corp');

        $this->assertDatabaseHas('customers', [
            'name' => 'Inline Client',
            'company_name' => 'Quick Corp',
            'phone' => '+94 77 888 9999',
        ]);
    }

    public function test_editing_draft_quotation_keeps_number_and_updates_items(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Initial Item')
            ->set('items.0.unit', 'Piece')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '1000.00')
            ->call('save')
            ->assertHasNoErrors();

        $quotation = Quotation::firstOrFail();

        Livewire::test(Builder::class, ['quotation' => $quotation])
            ->set('items.0.product_name', 'Revised Item')
            ->set('items.0.quantity', '3')
            ->call('save')
            ->assertHasNoErrors();

        $quotation->refresh()->load('items');
        $this->assertSame(now()->format('y').'001', $quotation->quotation_number);
        $this->assertSame('3000.00', $quotation->grand_total);
        $this->assertSame('Revised Item', $quotation->items[0]->product_name);
    }

    public function test_locked_quotations_cannot_be_edited(): void
    {
        $staff = User::factory()->create();
        $accepted = Quotation::factory()->status(QuotationStatus::Accepted)->create();

        $this->actingAs($staff)
            ->get(route('quotations.edit', $accepted))
            ->assertForbidden();
    }

    public function test_builder_validates_required_fields_and_dates(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->set('quotation_date', '2026-12-20')
            ->set('valid_until', '2026-12-10')
            ->call('save')
            ->assertHasErrors(['customer_id', 'valid_until', 'items']);
    }

    public function test_dashboard_displays_live_quotation_stats_and_recent_list(): void
    {
        $staff = User::factory()->create();
        Quotation::factory()->status(QuotationStatus::Draft)->create(['quotation_number' => 'QT-00010']);
        Quotation::factory()->status(QuotationStatus::Accepted)->create(['quotation_number' => 'QT-00011']);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('QT-00010')
            ->assertSee('QT-00011');
    }

    public function test_allow_tax_override_property_is_locked_against_client_mutation(): void
    {
        $staff = User::factory()->create();
        $settings = CompanySetting::current();
        $settings->allow_tax_override = false;
        $settings->save();

        $this->actingAs($staff);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Builder::class)
            ->set('allowTaxOverride', true);
    }

    public function test_builder_rejects_soft_deleted_customer_at_validation_layer(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create();
        $customer->delete();

        $this->actingAs($staff);

        Livewire::test(Builder::class)
            ->set('customer_id', $customer->id)
            ->call('addCustomItem')
            ->set('items.0.product_name', 'Service')
            ->set('items.0.unit', 'Hour')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '500.00')
            ->call('save')
            ->assertHasErrors(['customer_id']);

        $this->assertSame(0, Quotation::query()->count());
    }
}
