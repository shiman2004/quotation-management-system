<?php

namespace App\Livewire\Quotations;

use App\Models\Quotation;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Quotation $quotation;

    public function mount(Quotation $quotation): void
    {
        $this->authorize('view', $quotation);
        $this->quotation = $quotation->load(['items', 'creator']);
    }

    public function updateStatus(string $nextStatusValue): void
    {
        $this->authorize('updateStatus', $this->quotation);

        $nextStatus = $this->quotation->transitionStatus($nextStatusValue);

        Flux::toast(
            variant: 'success',
            text: __('Quotation :number marked as :status.', [
                'number' => $this->quotation->quotation_number,
                'status' => $nextStatus->label(),
            ]),
        );
    }

    public function deleteQuotation(): void
    {
        $this->authorize('delete', $this->quotation);

        $number = $this->quotation->quotation_number;
        $this->quotation->delete();

        Flux::toast(variant: 'success', text: __('Quotation :number deleted.', ['number' => $number]));

        $this->redirect(route('quotations.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.quotations.show', [
            'allowedTransitions' => $this->quotation->status->allowedTransitions(),
        ])->title(__('Quotation :number', ['number' => $this->quotation->quotation_number]));
    }
}
