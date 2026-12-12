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
     * Summary KPI cards computed in a single aggregate SQL query.
     *
     * @return list<array{label: string, icon: string, value: int}>
     */
    public function stats(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        /** @var object{total: int|string|null, this_month: int|string|null, pending: int|string|null, accepted: int|string|null}|null $row */
        $row = Quotation::query()
            ->selectRaw(
                'COUNT(*) as total, '.
                'SUM(CASE WHEN quotation_date BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_month, '.
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as pending, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as accepted',
                [
                    $monthStart,
                    $monthEnd,
                    QuotationStatus::Draft->value,
                    QuotationStatus::Sent->value,
                    QuotationStatus::Accepted->value,
                ],
            )
            ->toBase()
            ->first();

        return [
            ['label' => __('Total quotations'), 'icon' => 'document-text', 'value' => (int) ($row->total ?? 0)],
            ['label' => __('Created this month'), 'icon' => 'calendar-days', 'value' => (int) ($row->this_month ?? 0)],
            ['label' => __('Pending (Draft + Sent)'), 'icon' => 'clock', 'value' => (int) ($row->pending ?? 0)],
            ['label' => __('Accepted'), 'icon' => 'check-circle', 'value' => (int) ($row->accepted ?? 0)],
        ];
    }

    public function render(): View
    {
        $recentQuotations = Quotation::query()
            ->select(['id', 'quotation_number', 'customer_name', 'customer_company', 'quotation_date', 'status', 'currency_code', 'grand_total'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.dashboard.dashboard', [
            'stats' => $this->stats(),
            'recentQuotations' => $recentQuotations,
        ]);
    }
}
