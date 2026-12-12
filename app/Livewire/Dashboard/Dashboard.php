<?php

namespace App\Livewire\Dashboard;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    /**
     * Summary KPI cards wired to live quotations data.
     *
     * @return list<array{label: string, icon: string, value: int}>
     */
    public function stats(): array
    {
        $total = Quotation::query()->count();
        $thisMonth = Quotation::query()
            ->whereBetween('quotation_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->count();
        $pending = Quotation::query()
            ->whereIn('status', [QuotationStatus::Draft, QuotationStatus::Sent])
            ->count();
        $accepted = Quotation::query()
            ->where('status', QuotationStatus::Accepted)
            ->count();

        return [
            ['label' => __('Total quotations'), 'icon' => 'document-text', 'value' => $total],
            ['label' => __('Created this month'), 'icon' => 'calendar-days', 'value' => $thisMonth],
            ['label' => __('Pending (Draft + Sent)'), 'icon' => 'clock', 'value' => $pending],
            ['label' => __('Accepted'), 'icon' => 'check-circle', 'value' => $accepted],
        ];
    }

    public function render(): View
    {
        $recentQuotations = Quotation::query()
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.dashboard.dashboard', [
            'stats' => $this->stats(),
            'recentQuotations' => $recentQuotations,
        ]);
    }
}
