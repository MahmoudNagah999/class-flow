<?php

namespace App\Filament\Widgets;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class AttendanceOverview extends ChartWidget
{
    protected ?string $pollingInterval = '60s';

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

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = Carbon::today()->subDays($daysAgo);
            $labels[] = $date->translatedFormat('D');

            $present[] = Attendance::query()
                ->whereDate('recorded_at', $date)
                ->where('status', AttendanceStatus::Present->value)
                ->count();
            $late[] = Attendance::query()
                ->whereDate('recorded_at', $date)
                ->where('status', AttendanceStatus::Late->value)
                ->count();
            $absent[] = Attendance::query()
                ->whereDate('recorded_at', $date)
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
