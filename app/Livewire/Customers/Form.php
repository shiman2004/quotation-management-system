<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Form extends Component
{
    public ?Customer $customer = null;

    public string $name = '';

    public string $company_name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public function mount(?Customer $customer = null): void
    {
        if ($customer instanceof Customer && $customer->exists) {
            $this->customer = $customer;
            $this->name = $customer->name;
            $this->company_name = $customer->company_name ?? '';
            $this->phone = $customer->phone;
            $this->email = $customer->email ?? '';
            $this->address = $customer->address ?? '';
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        $attributes = [
            'name' => trim($validated['name']),
            'company_name' => $this->nullableTrimmed($validated['company_name'] ?? null),
            'phone' => trim($validated['phone']),
            'email' => $this->nullableTrimmed($validated['email'] ?? null),
            'address' => $this->nullableTrimmed($validated['address'] ?? null),
        ];

        if ($this->customer instanceof Customer && $this->customer->exists) {
            $this->customer->update($attributes);
            Flux::toast(variant: 'success', text: __('Customer updated.'));
        } else {
            Customer::query()->create($attributes);
            Flux::toast(variant: 'success', text: __('Customer created.'));
        }

        $this->redirect(route('customers.index'), navigate: true);
    }

    public function render(): View
    {
        $isEditing = $this->customer instanceof Customer && $this->customer->exists;

        return view('livewire.customers.form', [
            'isEditing' => $isEditing,
        ])->title($isEditing ? __('Edit Customer') : __('Add Customer'));
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
