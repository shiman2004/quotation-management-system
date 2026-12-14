<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Customers')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public ?int $viewingCustomerId = null;

    public bool $showViewModal = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function viewCustomer(int $customerId): void
    {
        $this->viewingCustomerId = $customerId;
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingCustomerId = null;
    }

    public function deleteCustomer(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);
        $customer->delete();

        if ($this->viewingCustomerId === $customerId) {
            $this->closeViewModal();
        }

        Flux::toast(variant: 'success', text: __('Customer deleted.'));
    }

    public function render(): View
    {
        $customers = Customer::query()
            ->select(['id', 'name', 'company_name', 'phone', 'email', 'address'])
            ->search($this->search)
            ->orderBy('name')
            ->paginate(15);

        $viewingCustomer = $this->viewingCustomerId !== null
            ? Customer::query()->find($this->viewingCustomerId)
            : null;

        return view('livewire.customers.index', [
            'customers' => $customers,
            'viewingCustomer' => $viewingCustomer,
        ]);
    }
}
