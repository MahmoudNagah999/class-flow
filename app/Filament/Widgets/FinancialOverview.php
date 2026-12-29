<?php

namespace App\Filament\Widgets;

use App\Models\Charge;
use App\Models\Payment;
use App\Tenancy\SubscriptionAccess;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class FinancialOverview extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return ! app(SubscriptionAccess::class)->isBlocked();
    }

    public function getHeading(): string
    {
        return __('dashboard.financial_overview');
    }

    protected function getData(): array
    {
        $labels = [];
        $charges = [];
        $payments = [];
        $timezone = app(TenantContext::class)->timezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $today->subDays($daysAgo);
            $startUtc = $date->utc();
            $endUtc = $date->addDay()->utc();
            $labels[] = $date->translatedFormat('D');

            $charges[] = (float) Charge::query()
                ->where('created_at', '>=', $startUtc)
                ->where('created_at', '<', $endUtc)
                ->where('status', 'valid')
                ->sum('amount');
            $payments[] = (float) Payment::query()
                ->where('received_at', '>=', $startUtc)
                ->where('received_at', '<', $endUtc)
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
