<?php

namespace App\Livewire\Dashboard;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    /**
     * Summary cards. Values are placeholders until the quotations
     * module exists (wired up in Phase 5/8).
     *
     * @return list<array{label: string, icon: string, value: string|null}>
     */
    public function stats(): array
    {
        return [
            ['label' => __('Total quotations'), 'icon' => 'document-text', 'value' => null],
            ['label' => __('Created this month'), 'icon' => 'calendar-days', 'value' => null],
            ['label' => __('Pending (Draft + Sent)'), 'icon' => 'clock', 'value' => null],
            ['label' => __('Accepted'), 'icon' => 'check-circle', 'value' => null],
        ];
    }

    public function render(): View
    {
        return view('livewire.dashboard.dashboard', [
            'stats' => $this->stats(),
        ]);
    }
}
