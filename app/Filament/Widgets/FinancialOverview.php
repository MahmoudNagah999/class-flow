<?php

namespace App\Filament\Widgets;

use App\Models\Charge;
use App\Models\Payment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class FinancialOverview extends ChartWidget
{
    protected ?string $pollingInterval = '60s';

    public function getHeading(): string
    {
        return __('dashboard.financial_overview');
    }

    protected function getData(): array
    {
        $labels = [];
        $charges = [];
        $payments = [];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = Carbon::today()->subDays($daysAgo);
            $labels[] = $date->translatedFormat('D');

            $charges[] = (float) Charge::query()
                ->whereDate('created_at', $date)
                ->where('status', 'valid')
                ->sum('amount');
            $payments[] = (float) Payment::query()
                ->whereDate('received_at', $date)
                ->where('status', 'valid')
                ->sum('amount');
        }

        return [
            'datasets' => [
                ['label' => __('dashboard.charges'), 'data' => $charges, 'borderColor' => '#f59e0b'],
                ['label' => __('dashboard.payments'), 'data' => $payments, 'borderColor' => '#3b82f6'],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
