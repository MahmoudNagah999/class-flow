<?php

namespace App\Filament\Widgets;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Tenancy\SubscriptionAccess;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class AttendanceOverview extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return ! app(SubscriptionAccess::class)->isBlocked();
    }

    public function getHeading(): string
    {
        return __('dashboard.attendance_overview');
    }

    protected function getData(): array
    {
        $labels = [];
        $present = [];
        $late = [];
        $absent = [];
        $timezone = app(TenantContext::class)->timezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $today->subDays($daysAgo);
            $startUtc = $date->utc();
            $endUtc = $date->addDay()->utc();
            $labels[] = $date->translatedFormat('D');

            $present[] = Attendance::query()
                ->where('recorded_at', '>=', $startUtc)
                ->where('recorded_at', '<', $endUtc)
                ->where('status', AttendanceStatus::Present->value)
                ->count();
            $late[] = Attendance::query()
                ->where('recorded_at', '>=', $startUtc)
                ->where('recorded_at', '<', $endUtc)
                ->where('status', AttendanceStatus::Late->value)
                ->count();
            $absent[] = Attendance::query()
                ->where('recorded_at', '>=', $startUtc)
                ->where('recorded_at', '<', $endUtc)
                ->where('status', AttendanceStatus::Absent->value)
                ->count();
        }

        return [
            'datasets' => [
                ['label' => __('dashboard.present'), 'data' => $present, 'borderColor' => '#22c55e'],
                ['label' => __('dashboard.late'), 'data' => $late, 'borderColor' => '#f59e0b'],
                ['label' => __('dashboard.absent'), 'data' => $absent, 'borderColor' => '#ef4444'],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
