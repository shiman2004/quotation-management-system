<?php

namespace Tests\Feature\Customers;

use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_customer_routes(): void
    {
        $customer = Customer::factory()->create();

        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('customers.create'))->assertRedirect(route('login'));
        $this->get(route('customers.edit', $customer))->assertRedirect(route('login'));
    }

    public function test_staff_and_admin_can_view_customers_index(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'Nimal Perera',
            'company_name' => 'Lanka Tech',
            'phone' => '+94 77 111 2222',
        ]);

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('customers.index'))
                ->assertOk()
                ->assertSee('Nimal Perera')
                ->assertSee('Lanka Tech')
                ->assertSee('+94 77 111 2222');
        }
    }

    public function test_user_can_create_a_customer(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(CustomerForm::class)
            ->set('name', 'Kamal Silva')
            ->set('company_name', 'Ceylon Exports')
            ->set('phone', '+94 71 555 6666')
            ->set('email', 'kamal@ceylonexports.lk')
            ->set('address', '45 Union Place, Colombo 02')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', [
            'name' => 'Kamal Silva',
            'company_name' => 'Ceylon Exports',
            'phone' => '+94 71 555 6666',
            'email' => 'kamal@ceylonexports.lk',
            'address' => '45 Union Place, Colombo 02',
            'deleted_at' => null,
        ]);
    }

    public function test_optional_customer_fields_can_be_left_blank(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(CustomerForm::class)
            ->set('name', 'Walk-in Buyer')
            ->set('company_name', '   ')
            ->set('phone', '+94 77 000 0000')
            ->set('email', '')
            ->set('address', '')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::where('name', 'Walk-in Buyer')->firstOrFail();

        $this->assertNull($customer->company_name);
        $this->assertNull($customer->email);
        $this->assertNull($customer->address);
        $this->assertSame('Walk-in Buyer', $customer->displayLabel());
    }

    public function test_user_can_edit_a_customer(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create([
            'name' => 'Old Name',
            'company_name' => 'Old Co',
            'phone' => '+94 70 111 1111',
        ]);

        $this->actingAs($staff);

        $this->get(route('customers.edit', $customer))
            ->assertOk()
            ->assertSee('Edit Customer');

        Livewire::test(CustomerForm::class, ['customer' => $customer])
            ->set('name', 'Updated Name')
            ->set('company_name', 'Updated Co')
            ->set('phone', '+94 70 999 9999')
            ->set('email', 'updated@example.com')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('customers.index'));

        $customer->refresh();

        $this->assertSame('Updated Name', $customer->name);
        $this->assertSame('Updated Co', $customer->company_name);
        $this->assertSame('+94 70 999 9999', $customer->phone);
        $this->assertSame('updated@example.com', $customer->email);
        $this->assertSame('Updated Name (Updated Co)', $customer->displayLabel());
    }

    public function test_customer_validation_rejects_invalid_input(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(CustomerForm::class)
            ->set('name', '')
            ->set('phone', '')
            ->set('email', 'invalid-email')
            ->call('save')
            ->assertHasErrors(['name', 'phone', 'email']);

        Livewire::test(CustomerForm::class)
            ->set('name', 'Valid Name')
            ->set('phone', str_repeat('1', 31))
            ->call('save')
            ->assertHasErrors(['phone']);
    }

    public function test_customers_can_be_searched_by_name_company_phone_or_email(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Customer::factory()->create([
            'name' => 'Amara Jayawardena',
            'company_name' => 'Sunrise Builders',
            'phone' => '+94 77 123 4567',
            'email' => 'amara@sunrise.lk',
        ]);

        Customer::factory()->create([
            'name' => 'Kasun Bandara',
            'company_name' => 'Ocean Freight',
            'phone' => '+94 71 987 6543',
            'email' => 'kasun@ocean.lk',
        ]);

        Livewire::test(CustomerIndex::class)
            ->set('search', 'Sunrise')
            ->assertSee('Amara Jayawardena')
            ->assertDontSee('Kasun Bandara')
            ->set('search', '987 6543')
            ->assertSee('Kasun Bandara')
            ->assertDontSee('Amara Jayawardena')
            ->set('search', 'amara@sunrise.lk')
            ->assertSee('Amara Jayawardena')
            ->assertDontSee('Kasun Bandara');
    }

    public function test_user_can_view_customer_details_in_modal(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create([
            'name' => 'Dilshan Fernando',
            'company_name' => 'Metro Hardware',
            'address' => '88 Kandy Road, Kadawatha',
        ]);

        $this->actingAs($staff);

        Livewire::test(CustomerIndex::class)
            ->call('viewCustomer', $customer->id)
            ->assertSet('showViewModal', true)
            ->assertSee('Dilshan Fernando')
            ->assertSee('Metro Hardware')
            ->assertSee('88 Kandy Road, Kadawatha')
            ->call('closeViewModal')
            ->assertSet('showViewModal', false);
    }

    public function test_deleting_a_customer_soft_deletes_the_record(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::factory()->create(['name' => 'To Archive']);

        $this->actingAs($staff);

        Livewire::test(CustomerIndex::class)
            ->call('deleteCustomer', $customer->id)
            ->assertDontSee('To Archive');

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $this->get(route('customers.edit', $customer))
            ->assertNotFound();
    }
}
