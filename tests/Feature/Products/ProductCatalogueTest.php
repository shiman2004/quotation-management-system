<?php

namespace Tests\Feature\Products;

use App\Livewire\Products\Form as ProductForm;
use App\Livewire\Products\Index as ProductIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_product_routes(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.index'))->assertRedirect(route('login'));
        $this->get(route('products.create'))->assertRedirect(route('login'));
        $this->get(route('products.edit', $product))->assertRedirect(route('login'));
    }

    public function test_staff_and_admin_can_view_product_catalogue(): void
    {
        $category = Category::factory()->create(['name' => 'Hardware']);
        Product::factory()->inCategory($category)->create([
            'name' => 'Laser Printer',
            'sku' => 'HW-001',
            'selling_price' => '45000.00',
        ]);

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('products.index'))
                ->assertOk()
                ->assertSee('Laser Printer')
                ->assertSee('HW-001')
                ->assertSee('Hardware')
                ->assertSee('45,000.00');
        }
    }

    public function test_user_can_create_a_product(): void
    {
        $staff = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Services']);

        $this->actingAs($staff);

        Livewire::test(ProductForm::class)
            ->set('name', 'Annual Maintenance')
            ->set('sku', 'SRV-100')
            ->set('category_id', (string) $category->id)
            ->set('unit', 'Service')
            ->set('selling_price', '12500.5')
            ->set('description', '12-month support contract')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Annual Maintenance',
            'sku' => 'SRV-100',
            'category_id' => $category->id,
            'unit' => 'Service',
            'selling_price' => '12500.50',
            'description' => '12-month support contract',
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function test_multiple_products_can_have_blank_sku_while_duplicate_skus_are_rejected(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(ProductForm::class)
            ->set('name', 'Custom Service A')
            ->set('sku', '')
            ->set('unit', 'Hour')
            ->set('selling_price', '2500')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(ProductForm::class)
            ->set('name', 'Custom Service B')
            ->set('sku', '   ')
            ->set('unit', 'Hour')
            ->set('selling_price', '3000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, Product::whereNull('sku')->count());

        Product::factory()->create(['sku' => 'UNIQ-01']);

        Livewire::test(ProductForm::class)
            ->set('name', 'Duplicate SKU Product')
            ->set('sku', 'UNIQ-01')
            ->set('unit', 'Piece')
            ->set('selling_price', '500')
            ->call('save')
            ->assertHasErrors(['sku']);
    }

    public function test_user_can_edit_a_product_and_keep_its_own_sku(): void
    {
        $staff = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Old Product',
            'sku' => 'KEEP-01',
            'selling_price' => '1000.00',
            'is_active' => true,
        ]);

        $this->actingAs($staff);

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Edit Product');

        Livewire::test(ProductForm::class, ['product' => $product])
            ->set('name', 'Updated Product')
            ->set('sku', 'KEEP-01')
            ->set('selling_price', '1500.25')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('products.index'));

        $product->refresh();

        $this->assertSame('Updated Product', $product->name);
        $this->assertSame('KEEP-01', $product->sku);
        $this->assertSame('1500.25', $product->selling_price);
        $this->assertFalse($product->is_active);
    }

    public function test_product_validation_rejects_invalid_input(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(ProductForm::class)
            ->set('name', '')
            ->set('unit', '')
            ->set('selling_price', '-50')
            ->set('category_id', '999999')
            ->call('save')
            ->assertHasErrors(['name', 'unit', 'selling_price', 'category_id']);

        Livewire::test(ProductForm::class)
            ->set('name', 'Bad Decimals')
            ->set('unit', 'Piece')
            ->set('selling_price', '10.123')
            ->call('save')
            ->assertHasErrors(['selling_price']);
    }

    public function test_products_can_be_searched_and_filtered_by_category_and_status(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        $hardware = Category::factory()->create(['name' => 'Hardware']);
        $software = Category::factory()->create(['name' => 'Software']);

        $activeHw = Product::factory()->inCategory($hardware)->create([
            'name' => 'Router X1',
            'sku' => 'NET-01',
            'is_active' => true,
        ]);

        $archivedHw = Product::factory()->inCategory($hardware)->inactive()->create([
            'name' => 'Legacy Modem',
            'sku' => 'NET-00',
        ]);

        $activeSw = Product::factory()->inCategory($software)->create([
            'name' => 'Antivirus License',
            'sku' => 'SW-01',
            'is_active' => true,
        ]);

        Livewire::test(ProductIndex::class)
            ->set('search', 'NET-01')
            ->assertSee('Router X1')
            ->assertDontSee('Antivirus License')
            ->set('search', '')
            ->set('categoryFilter', (string) $software->id)
            ->assertSee('Antivirus License')
            ->assertDontSee('Router X1')
            ->set('categoryFilter', '')
            ->set('statusFilter', 'inactive')
            ->assertSee('Legacy Modem')
            ->assertDontSee('Router X1')
            ->set('statusFilter', 'active')
            ->assertSee('Router X1')
            ->assertSee('Antivirus License')
            ->assertDontSee('Legacy Modem');

        $activeIds = Product::active()->pluck('id')->all();
        $this->assertContains($activeHw->id, $activeIds);
        $this->assertContains($activeSw->id, $activeIds);
        $this->assertNotContains($archivedHw->id, $activeIds);
    }

    public function test_user_can_archive_reactivate_view_and_soft_delete_product(): void
    {
        $staff = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Office Chair',
            'description' => 'Ergonomic mesh chair',
            'is_active' => true,
        ]);

        $this->actingAs($staff);

        Livewire::test(ProductIndex::class)
            ->call('viewProduct', $product->id)
            ->assertSet('showViewModal', true)
            ->assertSee('Ergonomic mesh chair')
            ->call('toggleActive', $product->id)
            ->assertHasNoErrors();

        $this->assertFalse($product->refresh()->is_active);

        Livewire::test(ProductIndex::class)
            ->call('toggleActive', $product->id);

        $this->assertTrue($product->refresh()->is_active);

        Livewire::test(ProductIndex::class)
            ->call('deleteProduct', $product->id)
            ->assertDontSee('Office Chair');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_categories_can_be_created_and_deleted_preserving_products(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(ProductIndex::class)
            ->set('newCategoryName', 'Networking')
            ->call('createCategory')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Networking')->firstOrFail();

        Livewire::test(ProductIndex::class)
            ->set('newCategoryName', 'Networking')
            ->call('createCategory')
            ->assertHasErrors(['newCategoryName']);

        $product = Product::factory()->inCategory($category)->create();

        Livewire::test(ProductIndex::class)
            ->call('deleteCategory', $category->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertNull($product->refresh()->category_id);
    }
}
