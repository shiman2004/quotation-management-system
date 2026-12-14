<?php

namespace App\Livewire\Products;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Product Catalogue')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $categoryFilter = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    public ?int $viewingProductId = null;

    public bool $showViewModal = false;

    public bool $showCategoriesModal = false;

    public string $newCategoryName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function viewProduct(int $productId): void
    {
        $this->viewingProductId = $productId;
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingProductId = null;
    }

    public function toggleActive(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $product->is_active = ! $product->is_active;
        $product->save();

        Flux::toast(
            variant: 'success',
            text: $product->is_active ? __('Product activated.') : __('Product archived.'),
        );
    }

    public function deleteProduct(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        $product->delete();

        if ($this->viewingProductId === $productId) {
            $this->closeViewModal();
        }

        Flux::toast(variant: 'success', text: __('Product deleted.'));
    }

    public function openCategoriesModal(): void
    {
        $this->resetErrorBag('newCategoryName');
        $this->newCategoryName = '';
        $this->showCategoriesModal = true;
    }

    public function createCategory(): void
    {
        $this->newCategoryName = trim($this->newCategoryName);

        $this->validate([
            'newCategoryName' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
        ], [], [
            'newCategoryName' => __('category name'),
        ]);

        Category::query()->create([
            'name' => $this->newCategoryName,
        ]);

        $this->newCategoryName = '';

        Flux::toast(variant: 'success', text: __('Category created.'));
    }

    public function deleteCategory(int $categoryId): void
    {
        $category = Category::query()->findOrFail($categoryId);
        $category->delete();

        if ($this->categoryFilter === (string) $categoryId) {
            $this->categoryFilter = '';
            $this->resetPage();
        }

        Flux::toast(variant: 'success', text: __('Category deleted.'));
    }

    public function render(): View
    {
        $query = Product::query()
            ->select(['id', 'category_id', 'name', 'sku', 'unit', 'selling_price', 'is_active'])
            ->with('category:id,name')
            ->search($this->search);

        if ($this->categoryFilter !== '') {
            $query->where('category_id', (int) $this->categoryFilter);
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->orderBy('name')->paginate(15);

        $categoriesQuery = Category::query()->select(['id', 'name'])->orderBy('name');
        if ($this->showCategoriesModal) {
            $categoriesQuery->withCount('products');
        }
        $categories = $categoriesQuery->get();

        $viewingProduct = $this->viewingProductId !== null
            ? Product::query()->with('category')->find($this->viewingProductId)
            : null;

        $currencyCode = CompanySetting::current()->currency_code;

        return view('livewire.products.index', [
            'products' => $products,
            'categories' => $categories,
            'viewingProduct' => $viewingProduct,
            'currencyCode' => $currencyCode,
            'hasActiveFilters' => trim($this->search) !== '' || $this->categoryFilter !== '' || $this->statusFilter !== 'all',
        ]);
    }
}
