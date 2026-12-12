<?php

namespace App\Livewire\Quotations;

use App\Models\Quotation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Quotation $quotation;

    public function mount(Quotation $quotation): void
    {
        $this->quotation = $quotation->load(['items', 'creator']);
    }

    public function render(): View
    {
        return view('livewire.quotations.show')
            ->title(__('Quotation :number', ['number' => $this->quotation->quotation_number]));
    }
}
