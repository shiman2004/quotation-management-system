<?php

namespace App\Livewire\Quotations;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('All Quotations')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function updateStatus(int $quotationId, string $nextStatusValue): void
    {
        $quotation = Quotation::query()->findOrFail($quotationId);
        $this->authorize('updateStatus', $quotation);

        $nextStatus = QuotationStatus::tryFrom($nextStatusValue);

        if (! $nextStatus instanceof QuotationStatus || ! $quotation->status->canTransitionTo($nextStatus)) {
            throw ValidationException::withMessages([
                'status' => __('Cannot change quotation status from :from to :to.', [
                    'from' => $quotation->status->label(),
                    'to' => $nextStatus instanceof QuotationStatus ? $nextStatus->label() : $nextStatusValue,
                ]),
            ]);
        }

        $quotation->status = $nextStatus;
        $quotation->save();

        Flux::toast(
            variant: 'success',
            text: __('Quotation :number marked as :status.', [
                'number' => $quotation->quotation_number,
                'status' => $nextStatus->label(),
            ]),
        );
    }

    public function deleteQuotation(int $quotationId): void
    {
        $quotation = Quotation::query()->findOrFail($quotationId);
        $this->authorize('delete', $quotation);

        $number = $quotation->quotation_number;
        $quotation->delete();

        Flux::toast(variant: 'success', text: __('Quotation :number deleted.', ['number' => $number]));
    }

    public function render(): View
    {
        $this->authorize('viewAny', Quotation::class);

        $query = Quotation::query()
            ->with('creator')
            ->search($this->search);

        $statusEnum = QuotationStatus::tryFrom($this->statusFilter);
        if ($statusEnum instanceof QuotationStatus) {
            $query->where('status', $statusEnum);
        }

        if ($this->dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dateFrom) === 1) {
            $query->whereDate('quotation_date', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dateTo) === 1) {
            $query->whereDate('quotation_date', '<=', $this->dateTo);
        }

        $quotations = $query->latest('id')->paginate(15);

        return view('livewire.quotations.index', [
            'quotations' => $quotations,
            'statuses' => QuotationStatus::cases(),
            'hasActiveFilters' => trim($this->search) !== ''
                || $this->statusFilter !== 'all'
                || $this->dateFrom !== ''
                || $this->dateTo !== '',
        ]);
    }
}
