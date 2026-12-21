<?php

namespace App\Actions;

use App\Enums\SessionStatus;
use App\Models\Schedule;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GenerateSessions
{
    public function handle(Schedule $schedule, ?CarbonImmutable $through = null): Collection
    {
        if ($schedule->status !== 'active') {
            return collect();
        }

        $rangeEnd = $through
            ?? ($schedule->ends_on?->toImmutable() ?? CarbonImmutable::now()->addDays(84));

        if ($schedule->ends_on !== null && $schedule->ends_on->toImmutable()->lt($rangeEnd)) {
            $rangeEnd = $schedule->ends_on->toImmutable();
        }

        $date = $schedule->starts_on->toImmutable();
        $weekdays = collect($schedule->weekdays ?? [])
            ->map(fn (mixed $day): int => is_numeric($day) ? (int) $day : 0)
            ->filter(fn (int $day): bool => $day >= 0 && $day <= 6);

        $created = collect();

        while ($date->lte($rangeEnd)) {
            $weekIndex = (int) floor($schedule->starts_on->diffInDays($date, false) / 7);

            $matchesRecurrence = match ($schedule->recurrence) {
                'daily' => (int) $schedule->starts_on->diffInDays($date, false) % max(1, $schedule->interval) === 0,
                'weekly' => $weekIndex % max(1, $schedule->interval) === 0
                    && ($weekdays->isEmpty() || $weekdays->contains((int) $date->dayOfWeek)),
                default => $weekdays->isEmpty() || $weekdays->contains((int) $date->dayOfWeek),
            };

            if ($matchesRecurrence) {
                [$hour, $minute] = array_pad(explode(':', $schedule->start_time), 2, '0');
                $startsAt = $date->setTime((int) $hour, (int) $minute);

                $endsAt = null;
                if ($schedule->end_time !== null) {
                    [$endHour, $endMinute] = array_pad(explode(':', $schedule->end_time), 2, '0');
                    $endsAt = $date->setTime((int) $endHour, (int) $endMinute);
                    if ($endsAt->lt($startsAt)) {
                        $endsAt = $endsAt->addDay();
                    }
                }

                $session = Session::query()->firstOrCreate(
                    [
                        'schedule_id' => $schedule->getKey(),
                        'starts_at' => $startsAt,
                    ],
                    [
                        'teaching_group_id' => $schedule->teaching_group_id,
                        'ends_at' => $endsAt,
                        'status' => SessionStatus::Scheduled,
                    ],
                );

                $created->push($session);
            }

            $date = $date->addDay();
        }

        return $created;
    }

    public function execute(Schedule $schedule, ?CarbonImmutable $through = null): Collection
    {
        return $this->handle($schedule, $through);
    }

    public function __invoke(Schedule $schedule, ?CarbonImmutable $through = null): Collection
    {
        return $this->handle($schedule, $through);
    }
}
